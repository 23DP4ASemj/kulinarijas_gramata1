<template>
  <v-container class="py-6" style="max-width: 1200px;">
    <v-row class="gy-6">
      <v-col cols="12">
        <v-card elevation="2" rounded="xl">
          <v-card-title class="d-flex align-center ga-2 py-5">
            <v-icon icon="mdi-folder-plus-outline" color="primary" />
            <span class="text-h6">Create Collection</span>
          </v-card-title>
          <v-divider />
          <v-card-text class="pa-6">
            <v-alert v-if="error" type="error" variant="tonal" class="mb-4" rounded="lg">
              {{ error }}
            </v-alert>
            <v-form @submit.prevent="createCollection">
              <v-row class="gy-4">
                <v-col cols="12" md="8">
                  <v-text-field v-model="newName" label="Collection name" required />
                </v-col>
                <v-col cols="12" md="4" class="d-flex align-end">
                  <v-btn type="submit" color="primary" variant="flat" :loading="creating" block>
                    Create
                  </v-btn>
                </v-col>
              </v-row>
            </v-form>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12">
        <v-card elevation="2" rounded="xl">
          <v-card-title class="d-flex align-center ga-2 py-5">
            <v-icon icon="mdi-folder-outline" color="primary" />
            <span class="text-h6">Your Collections</span>
          </v-card-title>
          <v-divider />
          <v-card-text class="pa-6">
            <v-row v-if="loading" class="gy-4">
              <v-col v-for="n in 4" :key="`collection-skel-${n}`" cols="12">
                <v-skeleton-loader type="card" />
              </v-col>
            </v-row>
            <v-alert v-else-if="collections.length === 0" type="info" variant="tonal" rounded="lg">
              No collections yet.
            </v-alert>
            <v-expansion-panels v-else>
              <v-expansion-panel v-for="c in collections" :key="c.id" rounded="xl" class="mb-4 elevation-0">
                <v-expansion-panel-title>
                  <div class="d-flex align-center ga-2">
                    <v-icon icon="mdi-folder" />
                    <span>{{ c.name }}</span>
                  </div>
                </v-expansion-panel-title>
                <v-expansion-panel-text>
                  <div class="d-flex flex-wrap ga-2">
                    <v-chip
                      v-for="r in c.recipes"
                      :key="r.id"
                      closable
                      size="small"
                      color="primary"
                      variant="tonal"
                      @click:close="removeRecipe(c.id, r.id)"
                    >
                      {{ r.title }}
                    </v-chip>
                  </div>
                  <v-alert v-if="c.recipes.length === 0" type="info" variant="tonal" class="mt-3" rounded="lg">
                    No recipes in this collection.
                  </v-alert>

                  <v-divider class="my-4" />

                  <v-form @submit.prevent="addRecipe(c.id)">
                    <v-row class="align-end">
                      <v-col cols="12" md="8">
                        <v-text-field
                          v-model.number="recipeToAdd[c.id]"
                          label="Recipe ID to add"
                          type="number"
                          min="1"
                          required
                        />
                      </v-col>
                      <v-col cols="12" md="4">
                        <v-btn type="submit" size="small" color="primary" variant="flat" block>
                          Add
                        </v-btn>
                      </v-col>
                    </v-row>
                  </v-form>
                </v-expansion-panel-text>
              </v-expansion-panel>
            </v-expansion-panels>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>
  </v-container>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { api } from '../api'

const loading = ref(false)
const creating = ref(false)
const error = ref('')

const collections = ref([])
const newName = ref('')

const recipeToAdd = reactive({})

async function load() {
  loading.value = true
  try {
    const res = await api.get('/collections')
    collections.value = res.data.collections || []
  } finally {
    loading.value = false
  }
}

async function createCollection() {
  error.value = ''
  creating.value = true
  try {
    await api.post('/collections', { name: newName.value })
    newName.value = ''
    await load()
  } catch (e) {
    error.value = e?.response?.data?.message || 'Failed to create collection'
  } finally {
    creating.value = false
  }
}

async function addRecipe(collectionId) {
  const recipeId = Number(recipeToAdd[collectionId])
  if (!recipeId) return
  error.value = ''
  try {
    await api.post(`/collections/${collectionId}/recipes`, { recipe_id: recipeId })
    recipeToAdd[collectionId] = ''
    await load()
  } catch (e) {
    error.value = e?.response?.data?.message || 'Failed to add recipe'
  }
}

async function removeRecipe(collectionId, recipeId) {
  error.value = ''
  try {
    await api.delete(`/collections/${collectionId}/recipes/${recipeId}`)
    await load()
  } catch (e) {
    error.value = e?.response?.data?.message || 'Failed to remove recipe'
  }
}

onMounted(load)
</script>
