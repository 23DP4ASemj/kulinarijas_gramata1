<template>
  <v-container class="py-6" style="max-width: 1200px;">
    <v-row class="gy-6">
      <v-col cols="12">
        <v-card elevation="2" rounded="xl">
          <v-card-title class="d-flex align-center ga-2 py-5">
            <v-icon icon="mdi-silverware-fork-knife" color="primary" />
            <span class="text-h6">Recipes</span>
          </v-card-title>
          <v-divider />
          <v-card-text class="pa-6">
            <v-form @submit.prevent="applyFilters">
              <v-row class="gy-3">
                <v-col cols="12" md="4">
                  <v-text-field
                    v-model="filters.q"
                    label="Search"
                    clearable
                    hide-details
                  />
                </v-col>
                <v-col cols="12" md="3">
                  <v-select
                    v-model="filters.categoryId"
                    :items="categories"
                    item-title="name"
                    item-value="id"
                    label="Category"
                    clearable
                    hide-details
                  />
                </v-col>
                <v-col cols="12" md="2">
                  <v-select
                    v-model="filters.difficulty"
                    :items="difficulties"
                    label="Difficulty"
                    clearable
                    hide-details
                  />
                </v-col>
                <v-col cols="12" md="2">
                  <v-select
                    v-model="filters.sort"
                    :items="sortOptions"
                    item-title="label"
                    item-value="value"
                    label="Sort"
                    hide-details
                  />
                </v-col>
                <v-col cols="12" md="1" class="d-flex align-end">
                  <v-btn type="submit" color="primary" block>Apply</v-btn>
                </v-col>
              </v-row>
            </v-form>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12">
        <v-progress-linear v-if="loading" indeterminate class="mb-4" />
        <v-alert v-if="error" type="error" variant="tonal" rounded="lg" class="mb-4">
          {{ error }}
        </v-alert>
        <v-alert v-else-if="!loading && recipes.length === 0" type="info" variant="tonal" rounded="lg">
          No recipes found.
        </v-alert>

        <v-row v-else class="gy-4">
          <v-col v-for="recipe in recipes" :key="recipe.id" cols="12" md="6" lg="4">
            <v-card class="recipe-card" variant="outlined" rounded="xl">
              <v-card-title class="d-flex align-center justify-space-between">
                <span class="text-truncate">{{ recipe.title }}</span>
                <v-btn
                  icon
                  variant="text"
                  :color="recipe.is_favorited_by_me ? 'red' : 'grey'"
                  :disabled="!authed"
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
                    {{ recipe.difficulty || 'Unknown' }}
                  </v-chip>
                  <span class="text-medium-emphasis">{{ recipe.prep_time_minutes ?? 0 }} min</span>
                </div>
                <div class="text-medium-emphasis d-flex align-center">
                  <v-icon icon="mdi-star" size="18" color="amber" class="me-1" />
                  <span>{{ formatNum(recipe.avg_rating) }}</span>
                  <span class="ms-2">({{ recipe.ratings_count }})</span>
                </div>
                <div class="text-medium-emphasis mt-1">
                  by
                  <v-btn
                    size="small"
                    variant="text"
                    class="px-1"
                    :disabled="!recipe.author?.id"
                    @click="goToAuthor(recipe)"
                  >
                    {{ recipe.author?.name || 'Unknown' }}
                  </v-btn>
                </div>
                <div class="mt-3 d-flex justify-space-between align-center">
                  <v-btn size="small" variant="flat" color="primary" @click="openRecipe(recipe.id)">
                    View
                  </v-btn>
                  <div class="text-caption text-medium-emphasis d-flex align-center">
                    <v-icon icon="mdi-heart" size="14" class="me-1" />
                    {{ recipe.favorites_count ?? 0 }}
                  </div>
                </div>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>

        <div v-if="pagination.lastPage > 1" class="d-flex justify-center mt-6">
          <v-pagination
            v-model="pagination.page"
            :length="pagination.lastPage"
            :total-visible="7"
          />
        </div>
      </v-col>
    </v-row>

    <RecipeModal
      v-model="recipeDialog"
      :recipeId="selectedRecipeId"
      @updated="handleRecipeUpdated"
      @favorite-updated="applyFavoriteUpdate"
    />
  </v-container>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { api } from '../api'
import { useAuth } from '../composables/useAuth'
import RecipeModal from '../components/RecipeModal.vue'

const router = useRouter()
const { state } = useAuth()
const authed = computed(() => !!state.token)

const loading = ref(false)
const error = ref('')
const categories = ref([])
const recipes = ref([])

const difficulties = ['Easy', 'Medium', 'Hard']
const sortOptions = [
  { label: 'Newest', value: 'newest' },
  { label: 'Top rated', value: 'rating' },
  { label: 'Top (weighted)', value: 'top' },
]

const filters = ref({
  q: '',
  categoryId: null,
  difficulty: null,
  sort: 'newest',
})

const pagination = ref({
  page: 1,
  perPage: 9,
  lastPage: 1,
  total: 0,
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

function goToAuthor(recipe) {
  const authorId = recipe?.author?.id
  if (!authorId) return
  if (!authed.value) {
    router.push({ name: 'login' })
    return
  }
  if (state.user?.id && Number(state.user.id) === Number(authorId)) {
    router.push({ name: 'profile' })
    return
  }
  router.push({ name: 'userProfile', params: { id: authorId } })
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
  if (!authed.value) {
    router.push({ name: 'login' })
    return
  }
  const action = recipe.is_favorited_by_me ? 'delete' : 'post'
  const res = await api[action](`/recipes/${recipe.id}/favorite`)
  updateRecipeInList(recipe.id, {
    is_favorited_by_me: !!res.data.is_favorited_by_me,
    favorites_count: res.data.favorites_count,
  })
}

async function loadCategories() {
  try {
    const res = await api.get('/categories')
    categories.value = res.data.categories || []
  } catch {
    categories.value = []
  }
}

async function loadRecipes() {
  loading.value = true
  error.value = ''
  try {
    const params = {
      page: pagination.value.page,
      per_page: pagination.value.perPage,
      sort: filters.value.sort,
    }
    if (filters.value.q) params.q = filters.value.q
    if (filters.value.categoryId) params.category_id = filters.value.categoryId
    if (filters.value.difficulty) params.difficulty = filters.value.difficulty

    const res = await api.get('/recipes', { params })
    recipes.value = res.data.data || []
    pagination.value.page = res.data.current_page || 1
    pagination.value.lastPage = res.data.last_page || 1
    pagination.value.total = res.data.total || recipes.value.length
  } catch (e) {
    error.value = e?.response?.data?.message || 'Failed to load recipes'
    recipes.value = []
  } finally {
    loading.value = false
  }
}

function applyFilters() {
  if (pagination.value.page === 1) {
    loadRecipes()
    return
  }
  pagination.value.page = 1
}

watch(
  () => pagination.value.page,
  () => {
    loadRecipes()
  }
)

onMounted(() => {
  loadCategories()
  loadRecipes()
})
</script>

<style scoped>
.recipe-card {
  transition: box-shadow 0.2s ease, transform 0.2s ease;
}

.recipe-card:hover {
  box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12);
  transform: translateY(-2px);
}
</style>

