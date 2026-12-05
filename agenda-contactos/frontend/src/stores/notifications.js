import { defineStore } from 'pinia'
import { ref } from 'vue'

/** Notificaciones visuales (toasts) para toda la aplicación. */
export const useNotificationsStore = defineStore('notifications', () => {
  const items = ref([])
  let nextId = 1

  function remove(id) {
    items.value = items.value.filter((item) => item.id !== id)
  }

  function push(type, message, duration = 4500) {
    if (!message) return
    // Evita duplicar el mismo mensaje si ya está en pantalla
    if (items.value.some((item) => item.message === message && item.type === type)) return
    const id = nextId++
    items.value.push({ id, type, message })
    if (duration > 0) setTimeout(() => remove(id), duration)
    return id
  }

  return {
    items,
    remove,
    push,
    success: (message, duration) => push('success', message, duration),
    error: (message, duration = 6500) => push('error', message, duration),
    warning: (message, duration) => push('warning', message, duration),
    info: (message, duration) => push('info', message, duration)
  }
})
