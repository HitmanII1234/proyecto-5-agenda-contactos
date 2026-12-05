/**
 * Lectura de la URL del Back-End desde /public/config.json.
 *
 * ÚNICO lugar donde se obtiene la URL del API. Para conectar con el
 * Back-End de otro equipo basta con editar config.json (también en dist/
 * o directamente en GitHub Pages) y recargar el navegador: no hay que
 * recompilar ni tocar ningún otro archivo.
 */

let cachedApiUrl = null
let pendingRequest = null

function configFileUrl() {
  // BASE_URL es "/" en desarrollo y "/<repositorio>/" en GitHub Pages.
  return `${import.meta.env.BASE_URL}config.json`
}

export async function getApiUrl() {
  if (cachedApiUrl) return cachedApiUrl

  if (!pendingRequest) {
    pendingRequest = (async () => {
      let response
      try {
        // no-store: siempre se lee la versión actual del archivo al recargar
        response = await fetch(configFileUrl(), { cache: 'no-store' })
      } catch {
        throw new Error('No se pudo cargar la configuración del API')
      }

      if (!response.ok) {
        throw new Error('No se pudo cargar la configuración del API')
      }

      let config
      try {
        config = await response.json()
      } catch {
        throw new Error('El archivo config.json no tiene un formato JSON válido')
      }

      const url = typeof config?.API_URL === 'string' ? config.API_URL.trim() : ''
      if (!/^https?:\/\//i.test(url)) {
        throw new Error('config.json debe contener "API_URL" con una URL http(s) válida')
      }

      cachedApiUrl = url.replace(/\/+$/, '')
      return cachedApiUrl
    })().finally(() => {
      pendingRequest = null
    })
  }

  return pendingRequest
}

/** URL ya cargada (o null si todavía no se leyó config.json). */
export function getCachedApiUrl() {
  return cachedApiUrl
}

/**
 * Convierte la foto que devuelve el API en una URL utilizable.
 * Acepta URLs absolutas (contrato), rutas absolutas del servidor
 * ("/api/uploads/...") o relativas a la carpeta del API ("uploads/...").
 */
export function resolveAssetUrl(path) {
  if (!path || typeof path !== 'string') return null
  if (/^(https?:|data:|blob:)/i.test(path)) return path

  const base = cachedApiUrl
  if (!base) return path

  if (path.startsWith('/')) {
    return new URL(path, base).toString()
  }
  return `${base}/${path.replace(/^\.?\/+/, '')}`
}
