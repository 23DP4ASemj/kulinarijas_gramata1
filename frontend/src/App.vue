<template>
  <v-app>
    <AppNavbar />
    <v-main>
      <v-container class="py-6">
        <router-view />
      </v-container>
    </v-main>
  </v-app>
</template>

<script setup>
import AppNavbar from './components/AppNavbar.vue'
</script>
