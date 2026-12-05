/** Acceso seguro a localStorage (puede fallar en modo privado o bloqueado). */

export function readStorage(key, fallback = null) {
  try {
    const value = window.localStorage.getItem(key)
    return value === null ? fallback : value
  } catch {
    return fallback
  }
}

export function readJsonStorage(key, fallback = null) {
  const value = readStorage(key)
  if (value === null) return fallback
  try {
    return JSON.parse(value)
  } catch {
    return fallback
  }
}

export function writeStorage(key, value) {
  try {
    if (value === null || value === undefined) {
      window.localStorage.removeItem(key)
    } else {
      window.localStorage.setItem(key, typeof value === 'string' ? value : JSON.stringify(value))
    }
  } catch {
    /* almacenamiento no disponible: la sesión dura sólo mientras la pestaña esté abierta */
  }
}
