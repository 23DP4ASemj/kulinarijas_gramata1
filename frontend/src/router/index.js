import { createRouter, createWebHistory } from 'vue-router'
import HomePage from '../pages/HomePage.vue'
import LoginPage from '../pages/LoginPage.vue'
import RegisterPage from '../pages/RegisterPage.vue'
import ProfilePage from '../pages/ProfilePage.vue'
import CollectionsPage from '../pages/CollectionsPage.vue'
import AddRecipePage from '../pages/AddRecipePage.vue'
import UserProfilePage from '../pages/UserProfilePage.vue'
import RecipesPage from '../pages/RecipesPage.vue'
import { isAuthenticated } from '../composables/useAuth'

const routes = [
  { path: '/', name: 'home', component: HomePage },
  { path: '/login', name: 'login', component: LoginPage, meta: { guestOnly: true } },
  { path: '/register', name: 'register', component: RegisterPage, meta: { guestOnly: true } },
  { path: '/recipes', name: 'recipes', component: RecipesPage },
  { path: '/profile', name: 'profile', component: ProfilePage, meta: { auth: true } },
  { path: '/users/:id', name: 'userProfile', component: UserProfilePage, meta: { auth: true } },
  { path: '/collections', name: 'collections', component: CollectionsPage, meta: { auth: true } },
  { path: '/add-recipe', name: 'addRecipe', component: AddRecipePage, meta: { auth: true } },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach((to) => {
  const authed = isAuthenticated()
  if (to.meta.auth && !authed) return { name: 'login' }
  if (to.meta.guestOnly && authed) return { name: 'home' }
  return true
})

export default router
