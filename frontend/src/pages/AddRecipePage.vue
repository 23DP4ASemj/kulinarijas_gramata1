<template>
  <v-container class="py-6" style="max-width: 1100px;">
    <v-row justify="center">
      <v-col cols="12" md="8">
        <v-card elevation="2" rounded="xl">
          <v-card-title class="d-flex align-center ga-2 py-5">
            <v-icon icon="mdi-plus-circle-outline" color="primary" />
            <span class="text-h6">Add Recipe</span>
          </v-card-title>
          <v-divider />
          <v-card-text class="pa-6">
            <v-alert v-if="success" type="success" variant="tonal" class="mb-4" rounded="lg">
              Recipe created
            </v-alert>
            <v-alert v-if="error" type="error" variant="tonal" class="mb-4" rounded="lg">
              {{ error }}
            </v-alert>

            <v-form @submit.prevent="onSubmit">
              <v-row class="gy-4">
                <v-col cols="12">
                  <v-text-field
                    v-model="title"
                    label="Title"
                    hint="Give your recipe a clear, descriptive name."
                    persistent-hint
                    required
                  />
                </v-col>
                <v-col cols="12">
                  <v-textarea
                    v-model="description"
                    label="Description"
                    hint="Include ingredients and steps so others can follow along."
                    persistent-hint
                    auto-grow
                    rows="4"
                  />
                </v-col>
                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="prepTime"
                    type="number"
                    min="0"
                    label="Prep time (minutes)"
                    hint="Optional estimate for preparation time."
                    persistent-hint
                  />
                </v-col>
                <v-col cols="12" md="6">
                  <v-select
                    v-model="difficulty"
                    :items="difficultyOptions"
                    label="Difficulty"
                    hint="Optional difficulty level."
                    persistent-hint
                    clearable
                  />
                </v-col>
                <v-col cols="12" md="8">
                  <v-select
                    v-model="categoryId"
                    :items="categories"
                    item-title="name"
                    item-value="id"
                    label="Category"
                    hint="Pick the closest match for your recipe."
                    persistent-hint
                    required
                    :loading="loadingCategories"
                  />
                </v-col>
                <v-col cols="12" md="4" class="d-flex align-end">
                  <v-row class="ga-2 w-100">
                    <v-col cols="12">
                      <v-btn
                        type="submit"
                        color="primary"
                        variant="flat"
                        :loading="loading"
                        :disabled="!categoryId"
                        block
                      >
                        Create
                      </v-btn>
                    </v-col>
                    <v-col cols="12">
                      <v-btn type="button" variant="text" :disabled="loading" block>
                        Cancel
                      </v-btn>
                    </v-col>
                  </v-row>
                </v-col>
              </v-row>
            </v-form>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>
  </v-container>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { api } from '../api'

const categories = ref([])
const title = ref('')
const description = ref('')
const categoryId = ref(null)
const prepTime = ref(null)
const difficulty = ref(null)
const difficultyOptions = ['Easy', 'Medium', 'Hard']
const loading = ref(false)
const loadingCategories = ref(false)
const error = ref('')
const success = ref(false)

async function loadCategories() {
  loadingCategories.value = true
  try {
    const res = await api.get('/categories')
    categories.value = res.data.categories || []
  } finally {
    loadingCategories.value = false
  }
}

async function onSubmit() {
  loading.value = true
  error.value = ''
  success.value = false
  try {
    const payload = {
      title: title.value,
      description: description.value,
      category_id: categoryId.value,
    }
    if (prepTime.value !== null && prepTime.value !== '') {
      payload.prep_time_minutes = Number(prepTime.value)
    }
    if (difficulty.value) {
      payload.difficulty = difficulty.value
    }
    await api.post('/recipes', payload)
    title.value = ''
    description.value = ''
    categoryId.value = null
    prepTime.value = null
    difficulty.value = null
    success.value = true
  } catch (e) {
    error.value = e?.response?.data?.message || 'Could not create recipe'
  } finally {
    loading.value = false
  }
}

onMounted(loadCategories)
</script>
