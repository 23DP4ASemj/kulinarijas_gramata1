<template>
  <v-container class="pg-home" fluid>
    <!-- Hero -->
    <v-row class="mb-8">
      <v-col cols="12">
        <v-card class="pg-card hero-card" elevation="0" rounded="xl">
          <div class="hero-content">
            <div>
              <div class="hero-title">
                Welcome back<span v-if="userName">, {{ userName }}</span>
              </div>
              <div class="hero-subtitle">
                Давайте создадим что-то вкусное сегодня. Новые идеи, лучшие авторы и топ‑рецепты — всё здесь.
              </div>
            </div>
            <v-btn color="primary" class="pg-btn" rounded="xl" @click="goToAdd">
              Add new recipe
            </v-btn>
          </div>
        </v-card>
      </v-col>
    </v-row>

    <!-- Stats -->
    <v-row class="mb-10" dense>
      <v-col cols="12" md="4">
        <v-card class="pg-card stat-card" elevation="0" rounded="xl">
          <div class="stat-label">Total recipes</div>
          <div class="stat-value">{{ stats.recipes_count }}</div>
        </v-card>
      </v-col>
      <v-col cols="12" md="4">
        <v-card class="pg-card stat-card" elevation="0" rounded="xl">
          <div class="stat-label">Total authors</div>
          <div class="stat-value">{{ stats.authors_count }}</div>
        </v-card>
      </v-col>
      <v-col cols="12" md="4">
        <v-card class="pg-card stat-card" elevation="0" rounded="xl">
          <div class="stat-label">Ratings</div>
          <div class="stat-value">{{ stats.ratings_count }}</div>
        </v-card>
      </v-col>
    </v-row>

    <!-- Top lists -->
    <v-row dense>
      <v-col cols="12" md="6">
        <v-card class="pg-card list-card" elevation="0" rounded="xl">
          <div class="card-head">
            <div>
              <div class="card-eyebrow">Top Recipes</div>
              <div class="card-title">Top Recipes</div>
            </div>
            <v-btn variant="text" class="pg-btn ghost" @click="goToAllRecipes">See all</v-btn>
          </div>

          <v-list class="pg-list" lines="two">
            <v-list-item
              v-for="recipe in topRecipes"
              :key="recipe.id"
              class="pg-list-item clickable"
              @click="openRecipe(recipe.id)"
            >
              <template #prepend>
                <div class="rank-pill">{{ recipe.rank }}</div>
              </template>

              <v-list-item-title class="list-title">{{ recipe.title }}</v-list-item-title>
              <v-list-item-subtitle class="list-subtitle">
                by {{ recipe.author?.name || 'Unknown' }} • {{ formatNum(recipe.avg_rating) }} ★
              </v-list-item-subtitle>

              <template #append>
                <v-chip size="small" class="pg-chip" color="warning" variant="tonal">
                  {{ recipe.difficulty || 'Easy' }}
                </v-chip>
              </template>
            </v-list-item>
          </v-list>
        </v-card>
      </v-col>

      <v-col cols="12" md="6">
        <v-card class="pg-card list-card" elevation="0" rounded="xl">
          <div class="card-head">
            <div>
              <div class="card-eyebrow">Top Authors</div>
              <div class="card-title">Top Authors</div>
            </div>
            <v-btn variant="text" class="pg-btn ghost" @click="goToAuthors">See all</v-btn>
          </div>

          <v-list class="pg-list" lines="two">
            <v-list-item
              v-for="author in topAuthors"
              :key="author.id"
              class="pg-list-item clickable"
              @click="goToAuthor(author)"
            >
              <template #prepend>
                <div class="rank-pill">{{ author.rank }}</div>
              </template>

              <v-list-item-title class="list-title">{{ author.name }}</v-list-item-title>
              <v-list-item-subtitle class="list-subtitle">
                {{ author.recipes_count }} recipes • {{ formatNum(author.avg_rating) }} ★
              </v-list-item-subtitle>

              <template #append>
                <v-btn size="small" variant="tonal" color="primary" class="pg-btn" @click.stop="goToAuthor(author)">
                  View
                </v-btn>
              </template>
            </v-list-item>
          </v-list>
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
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { api } from '../api'
import { useAuth } from '../composables/useAuth'
import RecipeModal from '../components/RecipeModal.vue'

const router = useRouter()
const { state } = useAuth()
const authed = computed(() => !!state.token)

const userName = computed(() => state.user?.name || '')

const stats = ref({
  recipes_count: 0,
  authors_count: 0,
  ratings_count: 0,
})

const topRecipes = ref([])
const topAuthors = ref([])
const recipeDialog = ref(false)
const selectedRecipeId = ref(null)

function formatNum(value) {
  const num = Number(value || 0)
  return num.toFixed(2)
}

function goToAdd() {
  router.push({ name: 'addRecipe' })
}

function goToAllRecipes() {
  router.push({ name: 'recipes' })
}

function goToAuthors() {
  router.push({ name: 'home' })
}

function goToAuthor(author) {
  const authorId = author?.id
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

function openRecipe(id) {
  selectedRecipeId.value = id
  recipeDialog.value = true
}

function updateRecipeInList(id, patch) {
  const idx = topRecipes.value.findIndex((item) => Number(item.id) === Number(id))
  if (idx === -1) return
  topRecipes.value[idx] = { ...topRecipes.value[idx], ...patch }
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

async function loadHome() {
  const res = await api.get('/home')
  stats.value = res.data.stats || stats.value

  const recipes = res.data.top_recipes || []
  topRecipes.value = recipes.slice(0, 6).map((r, idx) => ({ ...r, rank: idx + 1 }))

  const authors = res.data.top_authors || []
  topAuthors.value = authors.slice(0, 6).map((a, idx) => ({ ...a, rank: idx + 1 }))
}

onMounted(loadHome)
</script>

<style scoped>
.pg-home {
  max-width: 1200px;
  margin: 0 auto;
  padding-top: 24px;
  padding-bottom: 48px;
}

.pg-card {
  position: relative;
  overflow: hidden;
  padding: 20px 22px;
  background: var(--pg-card-bg);
  border: 1px solid var(--pg-card-border);
  box-shadow: var(--pg-card-shadow);
  backdrop-filter: blur(18px) saturate(140%);
  transition: transform 200ms ease-out, box-shadow 200ms ease-out, border-color 200ms ease-out;
}

.pg-card::before {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: inherit;
  pointer-events: none;
  background: var(--pg-card-sheen);
  opacity: 0.6;
}

.pg-card:hover {
  transform: translateY(-2px);
  border-color: var(--pg-hover-outline);
  box-shadow: var(--pg-card-hover-shadow);
}

.hero-card {
  padding: 28px;
}

.hero-content {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
  flex-wrap: wrap;
}

.hero-title {
  font-size: 28px;
  font-weight: 600;
  color: var(--pg-text-primary);
}

.hero-subtitle {
  margin-top: 8px;
  color: var(--pg-text-secondary);
  max-width: 560px;
}

.stat-card {
  min-height: 100px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.stat-label {
  text-transform: uppercase;
  letter-spacing: 0.12em;
  font-size: 12px;
  color: var(--pg-text-muted);
}

.stat-value {
  font-size: 28px;
  font-weight: 600;
  color: var(--pg-text-primary);
}

.list-card {
  padding: 18px 18px 10px;
}

.card-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
}

.card-eyebrow {
  text-transform: uppercase;
  letter-spacing: 0.14em;
  font-size: 11px;
  color: var(--pg-text-muted);
}

.card-title {
  font-size: 20px;
  font-weight: 600;
  color: var(--pg-text-primary);
}

.pg-list {
  background: transparent;
}

.pg-list-item {
  margin-bottom: 8px;
  border-radius: 16px;
  transition: background 200ms ease-out;
}

.pg-list-item.clickable {
  cursor: pointer;
}

.pg-list-item:hover {
  background: var(--pg-list-hover);
}

.rank-pill {
  width: 32px;
  height: 32px;
  border-radius: 999px;
  display: grid;
  place-items: center;
  background: rgba(var(--v-theme-primary), 0.16);
  color: rgb(var(--v-theme-primary));
  font-weight: 600;
}

.list-title {
  color: var(--pg-text-primary);
}

.list-subtitle {
  color: var(--pg-text-secondary);
}

.pg-btn {
  text-transform: none;
  border-radius: 16px;
  font-weight: 500;
}

.pg-btn.ghost {
  color: var(--pg-text-secondary);
}

.pg-chip {
  border-radius: 999px;
  border: 1px solid var(--pg-outline);
}
</style>
