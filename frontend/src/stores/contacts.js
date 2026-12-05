import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { contactService } from '@/services/contactService'
import { parseDate } from '@/utils/format'

/** Store de contactos del usuario autenticado. */
export const useContactsStore = defineStore('contacts', () => {
  const items = ref([])
  const loading = ref(false)
  const error = ref('')
  const loaded = ref(false)

  const total = computed(() => items.value.length)

  const stats = computed(() => {
    const now = new Date()
    const thisMonth = items.value.filter((c) => {
      const date = parseDate(c.fecha_creacion)
      return date && date.getMonth() === now.getMonth() && date.getFullYear() === now.getFullYear()
    }).length
    return {
      total: items.value.length,
      withEmail: items.value.filter((c) => c.email).length,
      withPhoto: items.value.filter((c) => c.foto).length,
      thisMonth
    }
  })

  async function fetchAll() {
    loading.value = true
    error.value = ''
    try {
      items.value = await contactService.list()
      loaded.value = true
    } catch (e) {
      error.value = e.message || 'No se pudieron cargar los contactos'
      throw e
    } finally {
      loading.value = false
    }
  }

  /** Siempre consulta el API para tener los datos actuales del contacto. */
  async function fetchOne(id) {
    const contact = await contactService.detail(id)
    upsert(contact)
    return contact
  }

  async function create(fields, foto) {
    const result = await contactService.create(fields, foto)
    if (result.contact?.id) upsert(result.contact)
    else loaded.value = false // se recargará la lista al volver a la agenda
    return result
  }

  async function update(id, fields, foto) {
    const result = await contactService.update(id, fields, foto)
    if (result.contact?.id) upsert(result.contact)
    else loaded.value = false
    return result
  }

  async function remove(id) {
    const result = await contactService.remove(id)
    items.value = items.value.filter((c) => String(c.id) !== String(id))
    return result
  }

  function upsert(contact) {
    if (!contact?.id) return
    const index = items.value.findIndex((c) => String(c.id) === String(contact.id))
    if (index >= 0) items.value.splice(index, 1, contact)
    else items.value.push(contact)
  }

  function reset() {
    items.value = []
    loaded.value = false
    error.value = ''
  }

  return { items, loading, error, loaded, total, stats, fetchAll, fetchOne, create, update, remove, reset }
})
