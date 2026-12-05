/**
 * Endpoints del CRUD de contactos (contrato del profesor).
 */

import api from './api'
import { resolveAssetUrl } from '@/config/api'

function extractList(response) {
  if (Array.isArray(response)) return response
  const list =
    response?.contactos ?? response?.data?.contactos ?? response?.data ?? response?.datos ?? []
  return Array.isArray(list) ? list : []
}

function extractContact(response) {
  const item =
    response?.contacto ?? response?.data?.contacto ?? response?.data ?? response?.datos ?? null
  if (Array.isArray(item)) return item[0] ?? null
  return item && typeof item === 'object' ? item : null
}

const text = (value) => (value === null || value === undefined ? '' : String(value))

export function normalizeContact(raw) {
  if (!raw) return null
  return {
    id: raw.id,
    usuario_id: raw.usuario_id ?? null,
    nombre: text(raw.nombre),
    apellido: text(raw.apellido),
    telefono: text(raw.telefono),
    email: text(raw.email),
    direccion: text(raw.direccion),
    notas: text(raw.notas),
    foto: resolveAssetUrl(raw.foto ?? raw.foto_url ?? null),
    fecha_creacion: raw.fecha_creacion ?? raw.created_at ?? null
  }
}

/** Arma el FormData con los nombres de campo del contrato. */
export function buildContactFormData(fields, foto, id = null) {
  const formData = new FormData()
  if (id !== null && id !== undefined) formData.append('id', id)
  ;['nombre', 'apellido', 'telefono', 'email', 'direccion', 'notas'].forEach((key) => {
    formData.append(key, (fields[key] ?? '').toString().trim())
  })
  if (foto instanceof File) formData.append('foto', foto)
  return formData
}

export const contactService = {
  async list() {
    const response = await api.get('contactos/listar.php')
    return extractList(response).map(normalizeContact)
  },

  async detail(id) {
    const response = await api.get('contactos/detalle.php', { id })
    const contact = normalizeContact(extractContact(response))
    if (!contact) throw new Error('El servidor no devolvió los datos del contacto')
    return contact
  },

  async create(fields, foto) {
    const response = await api.post('contactos/crear.php', buildContactFormData(fields, foto))
    return { message: response.message, contact: normalizeContact(extractContact(response)) }
  },

  async update(id, fields, foto) {
    const response = await api.post(
      'contactos/actualizar.php',
      buildContactFormData(fields, foto, id)
    )
    return { message: response.message, contact: normalizeContact(extractContact(response)) }
  },

  async remove(id) {
    // El id viaja en el cuerpo JSON y también en la URL (?id=) para que funcione
    // con Back-Ends que lean php://input, $_GET o $_REQUEST.
    const response = await api.post(`contactos/eliminar.php?id=${encodeURIComponent(id)}`, { id })
    return { message: response.message }
  }
}

export default contactService
