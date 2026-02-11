import 'vuetify/styles'
import { createVuetify } from 'vuetify'

const THEME_KEY = 'kg_theme'

export function getInitialTheme() {
  const saved = localStorage.getItem(THEME_KEY)
  return saved === 'dark' ? 'dark' : 'light'
}

export function setSavedTheme(themeName) {
  localStorage.setItem(THEME_KEY, themeName)
}

export const vuetify = createVuetify({
  theme: {
    defaultTheme: getInitialTheme(),
    themes: {
      light: {
        dark: false,
        colors: {
          background: '#F6F2EC',
          surface: '#FFFFFF',
          'surface-variant': '#F4EFE7',
          'surface-bright': '#FFFFFF',
          primary: '#FF8A3D',
          secondary: '#0891B2',
          info: '#0891B2',
          success: '#22C55E',
          warning: '#F59E0B',
          error: '#EF4444',
          'on-background': '#1F2937',
          'on-surface': '#1F2937',
        },
        variables: {
          'border-color': '#E5E7EB',
          'high-emphasis-opacity': 0.9,
          'medium-emphasis-opacity': 0.7,
          'disabled-opacity': 0.38,
        },
      },
      dark: {
        dark: true,
        colors: {
          background: '#070A12',
          surface: '#0B1220',
          'surface-variant': '#0E1628',
          'surface-bright': '#111A2E',
          primary: '#FF8A3D',
          secondary: '#6EE7FF',
          info: '#6EE7FF',
          success: '#22C55E',
          warning: '#F59E0B',
          error: '#F87171',
          'on-background': '#EAF0FF',
          'on-surface': '#EAF0FF',
        },
        variables: {
          'border-color': '#2A3144',
          'high-emphasis-opacity': 0.9,
          'medium-emphasis-opacity': 0.72,
          'disabled-opacity': 0.44,
        },
      },
    },
  },
})

export { THEME_KEY }

