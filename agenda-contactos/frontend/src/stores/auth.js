import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { authService, extractUser, normalizeUser } from '@/services/authService'
import { readJsonStorage, readStorage, writeStorage } from '@/utils/storage'

const TOKEN_KEY = 'libreta_token'
const USER_KEY = 'libreta_usuario'

/**
 * Store de autenticación.
 * El token propietario vive en Pinia y se persiste en localStorage para
 * restaurar la sesión al recargar la página.
 */
export const useAuthStore = defineStore('auth', () => {
  const token = ref(readStorage(TOKEN_KEY))
  const user = ref(readJsonStorage(USER_KEY))
  const profileLoading = ref(false)

  const isAuthenticated = computed(() => Boolean(token.value))
  const username = computed(() => user.value?.nombre_de_usuario || '')

  function persist() {
    writeStorage(TOKEN_KEY, token.value)
    writeStorage(USER_KEY, user.value)
  }

  function setUser(raw) {
    const normalized = normalizeUser(raw)
    if (normalized) {
      // Conserva datos que una respuesta parcial no traiga (p. ej. fecha_registro)
      user.value = { ...(user.value ?? {}), ...stripEmpty(normalized) }
      persist()
    }
  }

  function clearSession() {
    token.value = null
    user.value = null
    persist()
  }

  async function login(nombreDeUsuario, password) {
    const response = await authService.login(nombreDeUsuario.trim(), password)
    const newToken = response.token ?? response.data?.token
    if (!newToken) throw new Error('El servidor no devolvió un token de sesión')

    token.value = newToken
    user.value = null
    setUser(extractUser(response) ?? { nombre_de_usuario: nombreDeUsuario.trim() })
    persist()

    // Completa el perfil (fecha de registro, etc.) sin bloquear el login
    fetchProfile().catch(() => {})
    return response
  }

  async function register({ nombreDeUsuario, password, foto }) {
    const formData = new FormData()
    formData.append('nombre_de_usuario', nombreDeUsuario.trim())
    formData.append('password', password)
    if (foto instanceof File) formData.append('foto', foto)
    return authService.register(formData)
  }

  async function fetchProfile() {
    if (!token.value) return null
    profileLoading.value = true
    try {
      const response = await authService.getProfile()
      setUser(extractUser(response))
      return user.value
    } finally {
      profileLoading.value = false
    }
  }

  async function updateProfile({ nombreDeUsuario, password, foto }) {
    const formData = new FormData()
    if (nombreDeUsuario) formData.append('nombre_de_usuario', nombreDeUsuario.trim())
    if (password) formData.append('password', password)
    if (foto instanceof File) formData.append('foto', foto)

    const response = await authService.updateProfile(formData)
    const updated = extractUser(response)
    if (updated) {
      setUser(updated)
    } else {
      await fetchProfile().catch(() => {})
    }
    return response
  }

  async function logout() {
    try {
      if (token.value) await authService.logout()
    } catch {
      /* aunque falle la red, la sesión local se cierra igual */
    } finally {
      clearSession()
    }
  }

  /** Al iniciar la app: valida el token guardado y refresca el perfil. */
  async function restore() {
    if (!token.value) return
    try {
      await fetchProfile()
    } catch (error) {
      if (error?.status === 401) clearSession()
    }
  }

  return {
    token,
    user,
    profileLoading,
    isAuthenticated,
    username,
    login,
    register,
    fetchProfile,
    updateProfile,
    logout,
    restore,
    clearSession
  }
})

function stripEmpty(object) {
  return Object.fromEntries(
    Object.entries(object).filter(([, value]) => value !== null && value !== undefined && value !== '')
  )
}
