<template>
  <v-container class="py-6" style="max-width: 1100px;">
    <v-row justify="center" class="gy-6">
      <v-col cols="12">
        <v-card elevation="2" rounded="xl">
          <v-card-title class="d-flex align-center ga-2 py-5">
            <v-icon icon="mdi-account-circle" color="primary" />
            <span class="text-h6">Profile</span>
          </v-card-title>
          <v-divider />
          <v-card-text class="pa-6">
            <v-progress-linear v-if="loading" indeterminate class="mb-4" />
            <template v-else>
              <v-alert v-if="error" type="error" variant="tonal" class="mb-4" rounded="lg">
                {{ error }}
              </v-alert>
              <v-row class="gy-4">
                <v-col cols="12" md="4">
                  <v-sheet class="pa-5" rounded="xl" border>
                    <div class="text-caption text-medium-emphasis">Name</div>
                    <div class="text-h6">{{ user?.name || '-' }}</div>
                  </v-sheet>
                </v-col>
                <v-col cols="12" md="4">
                  <v-sheet class="pa-5" rounded="xl" border>
                    <div class="text-caption text-medium-emphasis">Email</div>
                    <div class="text-h6">{{ user?.email || '-' }}</div>
                  </v-sheet>
                </v-col>
                <v-col cols="12" md="4">
                  <v-sheet class="pa-5" rounded="xl" border>
                    <div class="text-caption text-medium-emphasis">Role</div>
                    <div class="text-h6">{{ user?.role || '-' }}</div>
                  </v-sheet>
                </v-col>
              </v-row>
              <v-row class="gy-4 mt-2">
                <v-col cols="12" md="6">
                  <v-sheet class="pa-5" rounded="xl" border>
                    <div class="text-caption text-medium-emphasis">Recipes</div>
                    <div class="text-h6">{{ stats.recipes_count }}</div>
                  </v-sheet>
                </v-col>
                <v-col cols="12" md="6">
                  <v-sheet class="pa-5" rounded="xl" border>
                    <div class="text-caption text-medium-emphasis">Avg rating</div>
                    <div class="text-h6">{{ formatNum(stats.average_rating_across_recipes) }}</div>
                  </v-sheet>
                </v-col>
              </v-row>
            </template>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12">
        <v-card elevation="2" rounded="xl">
          <v-card-title class="d-flex align-center ga-2 py-5">
            <v-icon icon="mdi-silverware-fork-knife" color="primary" />
            <span class="text-h6">Your Recipes</span>
          </v-card-title>
          <v-divider />
          <v-card-text class="pa-6">
            <v-row v-if="loading" class="gy-4">
              <v-col v-for="n in 4" :key="`profile-recipe-skel-${n}`" cols="12" md="6">
                <v-skeleton-loader type="card" />
              </v-col>
            </v-row>
            <v-alert v-else-if="recipes.length === 0" type="info" variant="tonal" rounded="lg">
              You have not added any recipes yet.
            </v-alert>
            <v-row v-else class="gy-4">
              <v-col v-for="recipe in recipes" :key="recipe.id" cols="12" md="6">
                <v-card variant="outlined" rounded="xl" class="hover-card">
                  <v-card-title class="text-truncate">{{ recipe.title }}</v-card-title>
                  <v-card-text class="text-medium-emphasis">
                    <div>Category: {{ recipe.category?.name || 'Uncategorized' }}</div>
                    <div>Rating: {{ formatNum(recipe.avg_rating) }} ({{ recipe.ratings_count }})</div>
                  </v-card-text>
                  <v-card-actions class="pt-0 px-4 pb-4">
                    <v-btn size="small" variant="flat" color="primary" @click="openRecipe(recipe.id)">
                      View
                    </v-btn>
                  </v-card-actions>
                </v-card>
              </v-col>
            </v-row>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>
  </v-container>

  <RecipeModal
    v-model="recipeDialog"
    :recipeId="selectedRecipeId"
    @updated="handleRecipeUpdated"
  />
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { api } from '../api'
import RecipeModal from '../components/RecipeModal.vue'

const loading = ref(false)
const error = ref('')
const user = ref(null)
const recipes = ref([])
const stats = ref({
  recipes_count: 0,
  average_rating_across_recipes: 0,
})

const recipeDialog = ref(false)
const selectedRecipeId = ref(null)

function formatNum(n) {
  const num = Number(n || 0)
  return num.toFixed(2)
}

function openRecipe(id) {
  selectedRecipeId.value = id
  recipeDialog.value = true
}

function updateRecipeInList(id, patch) {
  const idx = recipes.value.findIndex((item) => Number(item.id) === Number(id))
  if (idx === -1) return
  recipes.value[idx] = { ...recipes.value[idx], ...patch }
}

async function handleRecipeUpdated() {
  if (!selectedRecipeId.value) return
  try {
    const res = await api.get(`/recipes/${selectedRecipeId.value}`)
    const recipe = res.data.recipe
    if (!recipe?.id) return
    updateRecipeInList(recipe.id, {
      avg_rating: recipe.avg_rating,
      ratings_count: recipe.ratings_count,
      prep_time_minutes: recipe.prep_time_minutes,
      difficulty: recipe.difficulty,
      favorites_count: recipe.favorites_count,
      is_favorited_by_me: recipe.is_favorited_by_me,
    })
  } catch {
    // ignore
  }
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const res = await api.get('/profile')
    user.value = res.data.user

    if (user.value?.id) {
      const details = await api.get(`/users/${user.value.id}`)
      stats.value = {
        recipes_count: details.data.recipes_count || 0,
        average_rating_across_recipes: details.data.average_rating_across_recipes || 0,
      }
      recipes.value = details.data.recipes || []
    } else {
      stats.value = { recipes_count: 0, average_rating_across_recipes: 0 }
      recipes.value = []
    }
  } catch (e) {
    error.value = e?.response?.data?.message || 'Failed to load profile'
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<style scoped>
.hover-card {
  transition: box-shadow 0.2s ease, transform 0.2s ease;
}

.hover-card:hover {
  box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12);
  transform: translateY(-2px);
}
</style>

