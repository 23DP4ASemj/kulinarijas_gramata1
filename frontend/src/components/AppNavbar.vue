<template>
  <v-app-bar flat>
    <v-app-bar-nav-icon @click="drawer = !drawer" class="d-sm-none" />
    <v-app-bar-title>
  <RouterLink
    to="/"
    style="text-decoration: none; color: inherit;"
  >
    Kulinarijas Grāmata
  </RouterLink>
</v-app-bar-title>


    <v-spacer />

    <v-btn icon @click="toggleTheme" :aria-label="themeLabel">
      <v-icon>{{ themeIcon }}</v-icon>
    </v-btn>

    <div class="d-none d-sm-flex ga-2">
      <template v-if="!authed">
        <v-btn variant="text" :to="{ name: 'recipes' }">Recipes</v-btn>
        <v-btn variant="text" :to="{ name: 'login' }">Login</v-btn>
        <v-btn variant="text" :to="{ name: 'register' }">Register</v-btn>
      </template>
      <template v-else>
        <v-btn variant="text" :to="{ name: 'recipes' }">Recipes</v-btn>
        <v-btn variant="text" :to="{ name: 'profile' }">Profile</v-btn>
        <v-btn variant="text" :to="{ name: 'addRecipe' }">Add Recipe</v-btn>
        <v-btn variant="text" :to="{ name: 'collections' }">Collections</v-btn>
        <v-btn variant="text" @click="onLogout">Logout</v-btn>
      </template>
    </div>
  </v-app-bar>

  <v-navigation-drawer v-model="drawer" temporary class="d-sm-none">
    <v-list nav>
      <template v-if="!authed">
        <v-list-item title="Recipes" @click="go('recipes')" />
        <v-list-item title="Login" @click="go('login')" />
        <v-list-item title="Register" @click="go('register')" />
      </template>
      <template v-else>
        <v-list-item title="Recipes" @click="go('recipes')" />
        <v-list-item title="Profile" @click="go('profile')" />
        <v-list-item title="Add Recipe" @click="go('addRecipe')" />
        <v-list-item title="Collections" @click="go('collections')" />
        <v-list-item title="Logout" @click="onLogout" />
      </template>
    </v-list>
  </v-navigation-drawer>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useTheme } from 'vuetify'
import { useAuth } from '../composables/useAuth'
import { setSavedTheme } from '../plugins/vuetify'

const drawer = ref(false)
const router = useRouter()
const { state, logout } = useAuth()
const authed = computed(() => !!state.token)

const theme = useTheme()

const themeIcon = computed(() => (theme.global.name.value === 'dark' ? 'mdi-weather-sunny' : 'mdi-weather-night'))
const themeLabel = computed(() => (theme.global.name.value === 'dark' ? 'Switch to light theme' : 'Switch to dark theme'))

function toggleTheme() {
  const next = theme.global.name.value === 'dark' ? 'light' : 'dark'
  theme.global.name.value = next
  setSavedTheme(next)
}

function go(name) {
  drawer.value = false
  router.push({ name })
}

async function onLogout() {
  await logout()
  drawer.value = false
  router.push({ name: 'home' })
}
</script>
