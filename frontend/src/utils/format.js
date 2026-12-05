/** Utilidades de presentación. */

export function fullName(contact) {
  return [contact?.nombre, contact?.apellido].filter(Boolean).join(' ').trim()
}

export function initials(name) {
  const parts = (name ?? '').trim().split(/\s+/).filter(Boolean)
  if (!parts.length) return '?'
  const first = parts[0][0] ?? ''
  const second = parts.length > 1 ? parts[parts.length - 1][0] : parts[0][1] ?? ''
  return (first + second).toUpperCase()
}

/** Primera letra para el índice alfabético (sin acentos; "#" para el resto). */
export function indexLetter(text) {
  const letter = (text ?? '')
    .trim()
    .charAt(0)
    .normalize('NFD')
    .replace(/[̀-ͯ]/g, '')
    .toUpperCase()
  if (letter === 'Ñ' || (text ?? '').trim().charAt(0).toUpperCase() === 'Ñ') return 'Ñ'
  return /^[A-Z]$/.test(letter) ? letter : '#'
}

/** Convierte "2026-11-26 17:55:29" (MySQL) o ISO en Date. */
export function parseDate(value) {
  if (!value) return null
  const date = new Date(String(value).replace(' ', 'T'))
  return Number.isNaN(date.getTime()) ? null : date
}

export function formatDate(value, options = { day: 'numeric', month: 'long', year: 'numeric' }) {
  const date = parseDate(value)
  return date ? date.toLocaleDateString('es-MX', options) : ''
}

export function greeting(date = new Date()) {
  const hour = date.getHours()
  if (hour < 12) return 'Buenos días'
  if (hour < 19) return 'Buenas tardes'
  return 'Buenas noches'
}

export function compareText(a, b) {
  return (a ?? '').localeCompare(b ?? '', 'es', { sensitivity: 'base' })
}
