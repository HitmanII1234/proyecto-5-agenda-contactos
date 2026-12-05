import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'
import { getApiUrl } from './config/api'
import { configureApi } from './services/api'
import { useAuthStore } from './stores/auth'
import { useContactsStore } from './stores/contacts'
import { useNotificationsStore } from './stores/notifications'

import './assets/css/main.css'
import './assets/css/components.css'
import './assets/css/layout.css'
import './assets/css/home.css'
import './assets/css/auth.css'
import './assets/css/dashboard.css'
import './assets/css/contacts.css'
import './assets/css/profile.css'

async function bootstrap() {
  const app = createApp(App)
  const pinia = createPinia()
  app.use(pinia)

  const auth = useAuthStore()
  const contacts = useContactsStore()
  const notify = useNotificationsStore()

  // Enlaza el servicio HTTP con el token de Pinia y la sesión expirada
  let handlingExpiredSession = false
  configureApi({
    getToken: () => auth.token,
    onUnauthorized: () => {
      if (handlingExpiredSession) return
      handlingExpiredSession = true
      auth.clearSession()
      contacts.reset()
      notify.warning('Tu sesión expiró. Inicia sesión nuevamente.')
      const current = router.currentRoute.value
      if (current.meta.requiresAuth) {
        router.replace({ name: 'login', query: { redirect: current.fullPath } })
      }
      setTimeout(() => (handlingExpiredSession = false), 1500)
    }
  })

  // Lee config.json antes de montar (necesario para resolver URLs de fotos)
  try {
    await getApiUrl()
  } catch (error) {
    notify.error(`${error.message}. Revisa el archivo config.json.`, 0)
  }

  app.use(router)
  await router.isReady()
  app.mount('#app')

  // Valida el token guardado y actualiza el perfil en segundo plano
  auth.restore()
}

bootstrap()
