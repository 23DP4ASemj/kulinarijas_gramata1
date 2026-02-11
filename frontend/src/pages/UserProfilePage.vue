<template>
  <v-container class="py-6" style="max-width: 1200px;">
    <v-row justify="center" class="gy-6">
      <v-col cols="12">
        <v-card class="mb-2" elevation="2" rounded="xl">
          <v-card-title class="d-flex align-center ga-2 py-5">
            <v-icon icon="mdi-account" color="primary" />
            <span class="text-h6">Author Profile</span>
          </v-card-title>
          <v-divider />
          <v-card-text class="pa-6">
            <v-progress-linear v-if="loading" indeterminate class="mb-4" />
            <template v-else>
              <v-alert v-if="error" type="error" variant="tonal" class="mb-4" rounded="lg">
                {{ error }}
              </v-alert>
              <v-row class="align-center">
                <v-col cols="12" md="6">
                  <div class="text-h6">{{ user?.name || 'User' }}</div>
                  <div class="text-medium-emphasis">Read-only profile</div>
                  <div class="d-flex align-center ga-2 mt-3">
                    <v-btn
                      color="primary"
                      rounded="pill"
                      :variant="user?.is_following ? 'outlined' : 'flat'"
                      @click="toggleFollow"
                    >
                      {{ user?.is_following ? 'Atsekot' : 'Sekot' }}
                    </v-btn>
                    <span class="text-medium-emphasis">{{ user?.followers_count ?? 0 }} sekotāji</span>
                  </div>
                </v-col>
                <v-col cols="12" md="6">
                  <v-row class="ga-2">
                    <v-col cols="12" md="4">
                      <v-sheet class="pa-5" rounded="xl" border>
                        <div class="text-caption text-medium-emphasis">Recipes</div>
                        <div class="text-h6">{{ user?.recipes_count ?? 0 }}</div>
                      </v-sheet>
                    </v-col>
                    <v-col cols="12" md="4">
                      <v-sheet class="pa-5" rounded="xl" border>
                        <div class="text-caption text-medium-emphasis">Avg rating</div>
                        <div class="text-h6">{{ formatNum(user?.average_rating_across_recipes) }}</div>
                      </v-sheet>
                    </v-col>
                    <v-col cols="12" md="4">
                      <v-sheet class="pa-5" rounded="xl" border>
                        <div class="text-caption text-medium-emphasis">Followers</div>
                        <div class="text-h6">{{ user?.followers_count ?? 0 }}</div>
                      </v-sheet>
                    </v-col>
                  </v-row>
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
            <span class="text-h6">User Recipes</span>
          </v-card-title>
          <v-divider />
          <v-card-text class="pa-6">
            <v-row v-if="loading" class="gy-4">
              <v-col v-for="n in 4" :key="`recipe-skel-${n}`" cols="12" md="6">
                <v-skeleton-loader type="card" />
              </v-col>
            </v-row>
            <v-alert v-else-if="recipes.length === 0" type="info" variant="tonal" rounded="lg">
              This user has not added any recipes yet.
            </v-alert>
            <v-row v-else class="gy-4">
              <v-col v-for="recipe in recipes" :key="recipe.id" cols="12" md="6">
                <v-card variant="outlined" rounded="xl" class="h-100 hover-card">
                  <v-card-title class="d-flex align-center justify-space-between">
                    <span class="text-truncate">{{ recipe.title }}</span>
                    <v-btn
                      icon
                      variant="text"
                      :color="recipe.is_favorited_by_me ? 'red' : 'grey'"
                      @click.stop="toggleFavorite(recipe)"
                    >
                      <v-icon :icon="recipe.is_favorited_by_me ? 'mdi-heart' : 'mdi-heart-outline'" />
                    </v-btn>
                  </v-card-title>
                  <v-card-text class="pt-0">
                    <div class="d-flex flex-wrap align-center ga-2 mb-3">
                      <v-chip size="small" color="primary" variant="tonal">
                        {{ recipe.category?.name || 'Uncategorized' }}
                      </v-chip>
                      <v-chip size="small" color="deep-orange" variant="tonal">
                        {{ recipe.difficulty || 'Nezināma' }}
                      </v-chip>
                      <span class="text-medium-emphasis">{{ recipe.prep_time_minutes ?? 0 }} min</span>
                    </div>
                    <div class="text-medium-emphasis d-flex align-center">
                      <v-icon icon="mdi-star" size="18" color="amber" class="me-1" />
                      <span>{{ formatNum(recipe.avg_rating) }}</span>
                      <span class="ms-2">({{ recipe.ratings_count }})</span>
                    </div>
                    <div class="mt-3">
                      <v-btn size="small" variant="flat" color="primary" @click="openRecipe(recipe.id)">
                        Skatīt recepti
                      </v-btn>
                    </div>
                  </v-card-text>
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
    @favorite-updated="applyFavoriteUpdate"
  />
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../api'
import { useAuth } from '../composables/useAuth'
import RecipeModal from '../components/RecipeModal.vue'

const route = useRoute()
const router = useRouter()
const { state } = useAuth()
const authed = computed(() => !!state.token)

const loading = ref(false)
const error = ref('')
const user = ref(null)
const recipes = ref([])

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

function ensureAuth() {
  if (authed.value) return true
  router.push({ name: 'login' })
  return false
}

function updateRecipeInList(id, patch) {
  const idx = recipes.value.findIndex((item) => Number(item.id) === Number(id))
  if (idx === -1) return
  recipes.value[idx] = { ...recipes.value[idx], ...patch }
}

async function applyFavoriteUpdate(payload) {
  if (!payload?.id) return
  updateRecipeInList(payload.id, payload)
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

async function toggleFavorite(recipe) {
  if (!recipe?.id) return
  if (!ensureAuth()) return
  const action = recipe.is_favorited_by_me ? 'delete' : 'post'
  const res = await api[action](`/recipes/${recipe.id}/favorite`)
  updateRecipeInList(recipe.id, {
    is_favorited_by_me: !!res.data.is_favorited_by_me,
    favorites_count: res.data.favorites_count,
  })
}

async function toggleFollow() {
  if (!user.value?.id) return
  if (state.user?.id && Number(state.user.id) === Number(user.value.id)) return
  if (!ensureAuth()) return
  const action = user.value.is_following ? 'delete' : 'post'
  const res = await api[action](`/users/${user.value.id}/follow`)
  user.value.is_following = !!res.data.is_following
  user.value.followers_count = res.data.followers_count
}

async function load() {
  const id = Number(route.params.id)
  if (!id) return
  if (state.user?.id && Number(state.user.id) === id) {
    router.replace({ name: 'profile' })
    return
  }
  loading.value = true
  error.value = ''
  user.value = null
  recipes.value = []
  try {
    const res = await api.get(`/users/${id}`)
    user.value = res.data
    recipes.value = res.data.recipes || []
  } catch (e) {
    error.value = e?.response?.data?.message || 'Failed to load user profile'
  } finally {
    loading.value = false
  }
}

watch(
  () => route.params.id,
  () => {
    load()
  }
)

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
