/** Validaciones de formularios (el Back-End vuelve a validar todo). */

export const MAX_IMAGE_MB = 2
export const MAX_IMAGE_BYTES = MAX_IMAGE_MB * 1024 * 1024
export const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp']
export const IMAGE_ACCEPT = '.jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp'

export function validateUsername(value) {
  const v = (value ?? '').trim()
  if (!v) return 'Escribe tu nombre de usuario'
  if (v.length < 3 || v.length > 50) return 'Debe tener entre 3 y 50 caracteres'
  if (!/^[A-Za-z0-9_.-]+$/.test(v)) return 'Usa sólo letras, números, punto, guion o guion bajo'
  return ''
}

export function validatePassword(value, { required = true } = {}) {
  const v = value ?? ''
  if (!v) return required ? 'Escribe una contraseña' : ''
  if (v.length < 6) return 'Debe tener al menos 6 caracteres'
  if (new TextEncoder().encode(v).length > 72) return 'No puede superar 72 caracteres'
  return ''
}

export function validatePasswordConfirm(password, confirm) {
  if (!confirm) return 'Confirma la contraseña'
  if (password !== confirm) return 'Las contraseñas no coinciden'
  return ''
}

export function validateRequired(value, message) {
  return (value ?? '').toString().trim() ? '' : message
}

export function validateMaxLength(value, max, label) {
  return (value ?? '').toString().trim().length > max ? `${label} no puede superar ${max} caracteres` : ''
}

export function validateEmail(value) {
  const v = (value ?? '').trim()
  if (!v) return ''
  if (v.length > 120) return 'El email no puede superar 120 caracteres'
  return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) ? '' : 'Escribe un email válido, por ejemplo ana@correo.com'
}

export function validatePhone(value) {
  const v = (value ?? '').trim()
  if (!v) return 'El teléfono es obligatorio'
  if (!/^[0-9+()\-.\s]{7,20}$/.test(v)) return 'Usa entre 7 y 20 caracteres: números, espacios, +, - o paréntesis'
  return ''
}

export function validateImageFile(file, { required = false } = {}) {
  if (!file) return required ? 'Selecciona una fotografía' : ''
  const extensionOk = /\.(jpe?g|png|webp)$/i.test(file.name || '')
  if (!ALLOWED_IMAGE_TYPES.includes(file.type) || !extensionOk) {
    return 'Formato no permitido. Usa JPG, PNG o WEBP'
  }
  if (file.size > MAX_IMAGE_BYTES) return `La imagen pesa más de ${MAX_IMAGE_MB} MB`
  return ''
}

/** Devuelve true si no hay mensajes de error. */
export function isValid(errors) {
  return Object.values(errors).every((message) => !message)
}
