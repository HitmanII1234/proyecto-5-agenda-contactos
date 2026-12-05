<script setup>
/** Diálogo de confirmación accesible (reemplaza a window.confirm). */
import { nextTick, onBeforeUnmount, ref, watch } from 'vue'
import AppIcon from './AppIcon.vue'

const props = defineProps({
  open: { type: Boolean, default: false },
  title: { type: String, default: '¿Confirmar acción?' },
  message: { type: String, default: '' },
  confirmText: { type: String, default: 'Confirmar' },
  cancelText: { type: String, default: 'Cancelar' },
  danger: { type: Boolean, default: false },
  loading: { type: Boolean, default: false }
})

const emit = defineEmits(['confirm', 'cancel'])
const cancelButton = ref(null)

function onKeydown(event) {
  if (event.key === 'Escape' && !props.loading) emit('cancel')
}

watch(
  () => props.open,
  async (isOpen) => {
    if (isOpen) {
      document.addEventListener('keydown', onKeydown)
      await nextTick()
      cancelButton.value?.focus()
    } else {
      document.removeEventListener('keydown', onKeydown)
    }
  }
)

onBeforeUnmount(() => document.removeEventListener('keydown', onKeydown))
</script>

<template>
  <Teleport to="body">
    <Transition name="dialog">
      <div v-if="open" class="dialog-backdrop" @click.self="!loading && emit('cancel')">
        <div class="dialog" role="alertdialog" aria-modal="true" aria-labelledby="dialog-title" aria-describedby="dialog-message">
          <div class="dialog__icon" :class="{ 'dialog__icon--danger': danger }">
            <AppIcon :name="danger ? 'trash' : 'info'" :size="22" />
          </div>
          <h2 id="dialog-title" class="dialog__title">{{ title }}</h2>
          <p id="dialog-message" class="dialog__message">
            <slot>{{ message }}</slot>
          </p>
          <div class="dialog__actions">
            <button ref="cancelButton" type="button" class="btn btn--ghost" :disabled="loading" @click="emit('cancel')">
              {{ cancelText }}
            </button>
            <button
              type="button"
              class="btn"
              :class="danger ? 'btn--danger' : 'btn--primary'"
              :disabled="loading"
              @click="emit('confirm')"
            >
              <span v-if="loading" class="spinner spinner--sm spinner--light" aria-hidden="true"></span>
              {{ confirmText }}
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
