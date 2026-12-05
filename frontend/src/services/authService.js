/**
 * Endpoints de autenticación y perfil (contrato del profesor).
 */

import api from './api'
import { resolveAssetUrl } from '@/config/api'

/** Extrae el usuario de la respuesta sin depender de una sola forma. */
export function extractUser(response) {
  if (!response || typeof response !== 'object') return null
  const candidate =
    response.usuario ?? response.user ?? response.data?.usuario ?? response.data ?? response.datos
  return candidate && typeof candidate === 'object' && !Array.isArray(candidate) ? candidate : null
}

export function normalizeUser(raw) {
  if (!raw) return null
  return {
    id: raw.id ?? raw.usuario_id ?? null,
    nombre_de_usuario: raw.nombre_de_usuario ?? raw.username ?? raw.nombre ?? '',
    foto: resolveAssetUrl(raw.foto ?? raw.foto_url ?? null),
    fecha_registro: raw.fecha_registro ?? raw.created_at ?? null,
    total_contactos: raw.total_contactos ?? null
  }
}

export const authService = {
  login(nombreDeUsuario, password) {
    return api.post(
      'auth/login.php',
      { nombre_de_usuario: nombreDeUsuario, password },
      { auth: false }
    )
  },

  /** @param {FormData} formData nombre_de_usuario, password, foto (opcional) */
  register(formData) {
    return api.post('auth/registrar.php', formData, { auth: false })
  },

  getProfile() {
    return api.get('auth/perfil.php')
  },

  /** @param {FormData} formData nombre_de_usuario, password, foto (todos opcionales) */
  updateProfile(formData) {
    return api.post('auth/editar.php', formData)
  },

  logout() {
    return api.post('auth/logout.php', {})
  }
}

export default authService
