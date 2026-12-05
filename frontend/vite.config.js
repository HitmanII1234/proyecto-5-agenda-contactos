import { fileURLToPath, URL } from 'node:url'
import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

/**
 * Ruta base para GitHub Pages.
 * Si tu repositorio se llama "proyecto-5-agenda-contactos", la app vivirá en
 * https://TU-USUARIO.github.io/proyecto-5-agenda-contactos/ → base '/proyecto-5-agenda-contactos/'.
 * Si publicas en https://TU-USUARIO.github.io/ (repo TU-USUARIO.github.io) usa '/'.
 *
 * Esto NO tiene nada que ver con la URL del API: esa vive sólo en public/config.json.
 */
const GITHUB_PAGES_BASE = '/proyecto-5-agenda-contactos/'

export default defineConfig(({ command, isPreview }) => ({
  // "npm run dev" usa "/"; "npm run build" y "npm run preview" usan la ruta de GitHub Pages
  base: command === 'serve' && !isPreview ? '/' : GITHUB_PAGES_BASE,
  plugins: [vue()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url))
    }
  }
}))
