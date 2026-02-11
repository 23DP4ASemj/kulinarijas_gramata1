import { reactive, readonly } from 'vue'
import { api } from '../api'

const TOKEN_KEY = 'kg_token'
const USER_KEY = 'kg_user'

const state = reactive({
  token: localStorage.getItem(TOKEN_KEY) || '',
  user: (() => {
    const raw = localStorage.getItem(USER_KEY)
    try { return raw ? JSON.parse(raw) : null } catch { return null }
  })(),
})

export function isAuthenticated() {
  return !!state.token
}

export function getToken() {
  return state.token || ''
}

export function clearAuth() {
  state.token = ''
  state.user = null
  save()
}

function save() {
  if (state.token) localStorage.setItem(TOKEN_KEY, state.token)
  else localStorage.removeItem(TOKEN_KEY)
  if (state.user) localStorage.setItem(USER_KEY, JSON.stringify(state.user))
  else localStorage.removeItem(USER_KEY)
}

export function useAuth() {
  async function register({ name, email, password }) {
    const res = await api.post('/register', { name, email, password })
    state.token = res.data.token
    state.user = res.data.user
    save()
  }

  async function login({ email, password }) {
    const res = await api.post('/login', { email, password })
    state.token = res.data.token
    state.user = res.data.user
    save()
  }

  async function logout() {
    try {
      await api.post('/logout')
    } finally {
      state.token = ''
      state.user = null
      save()
    }
  }

  function setUser(user) {
    state.user = user
    save()
  }

  return {
    state: readonly(state),
    register,
    login,
    logout,
    setUser,
  }
}

export { TOKEN_KEY, USER_KEY }
