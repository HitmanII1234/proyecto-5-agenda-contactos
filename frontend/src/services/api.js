/**
 * Servicio HTTP centralizado (Fetch API).
 * Todas las peticiones de la aplicación pasan por aquí.
 */

import { getApiUrl } from '@/config/api'

export class ApiError extends Error {
  constructor(message, status = 0, data = null) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.data = data
  }

  /** Errores por campo si el servidor los envía ({ errores: { campo: msg } }). */
  get fieldErrors() {
    const errors = this.data?.errores ?? this.data?.errors
    return errors && typeof errors === 'object' && !Array.isArray(errors) ? errors : {}
  }
}

let tokenProvider = () => null
let unauthorizedHandler = null

/** Lo configura main.js para enlazar el token de Pinia y la sesión expirada. */
export function configureApi({ getToken, onUnauthorized } = {}) {
  if (typeof getToken === 'function') tokenProvider = getToken
  if (typeof onUnauthorized === 'function') unauthorizedHandler = onUnauthorized
}

const STATUS_MESSAGES = {
  400: 'La solicitud no es válida. Revisa los datos enviados.',
  401: 'Tu sesión no es válida. Inicia sesión nuevamente.',
  403: 'No tienes permiso para realizar esta acción.',
  404: 'El recurso solicitado no existe.',
  405: 'El servidor no acepta este método.',
  409: 'Los datos entran en conflicto con un registro existente.',
  413: 'El archivo es demasiado grande.',
  415: 'El formato del archivo no está permitido.',
  422: 'Hay datos con un formato incorrecto.',
  500: 'Error interno del servidor. Inténtalo más tarde.',
  502: 'El servidor no está disponible en este momento.',
  503: 'El servidor no está disponible en este momento.'
}

/** Interpreta el cuerpo de la respuesta tolerando BOM o espacios previos. */
function parseBody(text) {
  if (!text) return null
  const clean = text.replace(/^﻿/, '').trim()
  try {
    return JSON.parse(clean)
  } catch {
    const start = clean.search(/[{[]/)
    if (start > 0) {
      try {
        return JSON.parse(clean.slice(start))
      } catch {
        return null
      }
    }
    return null
  }
}

function buildUrl(baseUrl, endpoint, params) {
  let url = `${baseUrl}/${endpoint.replace(/^\/+/, '')}`
  if (params) {
    const query = new URLSearchParams()
    Object.entries(params).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') query.append(key, value)
    })
    const qs = query.toString()
    if (qs) url += (url.includes('?') ? '&' : '?') + qs
  }
  return url
}

/**
 * @param {string} endpoint  Ruta relativa al API, p. ej. "contactos/listar.php"
 * @param {object} options   { method, body, params, auth }
 *   body: objeto (se envía como JSON) o FormData (multipart, sin Content-Type manual)
 */
export async function request(endpoint, { method = 'GET', body, params, auth = true } = {}) {
  let baseUrl
  try {
    baseUrl = await getApiUrl()
  } catch (error) {
    throw new ApiError(error.message, 0)
  }

  const headers = { Accept: 'application/json' }
  const token = auth ? tokenProvider() : null
  if (token) headers.Authorization = `Bearer ${token}`

  let payload
  if (body instanceof FormData) {
    payload = body // Fetch genera el boundary de multipart/form-data
  } else if (body !== undefined && body !== null) {
    headers['Content-Type'] = 'application/json'
    payload = JSON.stringify(body)
  }

  let response
  try {
    response = await fetch(buildUrl(baseUrl, endpoint, params), {
      method,
      headers,
      body: payload
    })
  } catch {
    throw new ApiError(
      'No se pudo conectar con el servidor. Verifica la URL del API en config.json, tu conexión y la configuración CORS del Back-End.',
      0
    )
  }

  const data = parseBody(await response.text())
  const failed = !response.ok || data === null || (data && data.success === false)

  if (failed) {
    let message = data?.message || data?.mensaje || data?.error
    if (!message) {
      message = response.ok
        ? 'El servidor respondió con un formato inválido (se esperaba JSON).'
        : STATUS_MESSAGES[response.status] || `Error inesperado del servidor (${response.status}).`
    }

    const tokenRejected =
      response.status === 401 || (response.status === 403 && /token/i.test(message))
    if (tokenRejected && token && unauthorizedHandler) {
      unauthorizedHandler(message)
    }

    throw new ApiError(message, response.status, data)
  }

  return data
}

export const api = {
  get: (endpoint, params, options = {}) => request(endpoint, { ...options, method: 'GET', params }),
  post: (endpoint, body, options = {}) => request(endpoint, { ...options, method: 'POST', body })
}

export default api
