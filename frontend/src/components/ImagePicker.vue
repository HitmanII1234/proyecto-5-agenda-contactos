<script setup>
/**
 * Selector de imagen con vista previa, arrastrar y soltar y validación.
 * v-model = File | null (archivo nuevo). currentUrl = foto existente.
 */
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import AppIcon from './AppIcon.vue'
import UserAvatar from './UserAvatar.vue'
import { IMAGE_ACCEPT, MAX_IMAGE_MB, validateImageFile } from '@/utils/validators'

const props = defineProps({
  modelValue: { default: null }, // File | null
  currentUrl: { type: String, default: null },
  name: { type: String, default: '' },
  required: { type: Boolean, default: false },
  error: { type: String, default: '' },
  label: { type: String, default: 'Fotografía' },
  inputId: { type: String, default: 'foto' },
  variant: { type: String, default: 'card' } // card | round
})

const emit = defineEmits(['update:modelValue', 'invalid'])

const input = ref(null)
const previewUrl = ref(null)
const dragging = ref(false)
const localError = ref('')

const shownError = computed(() => localError.value || props.error)
const displayUrl = computed(() => previewUrl.value || props.currentUrl)

function revoke() {
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
  previewUrl.value = null
}

watch(
  () => props.modelValue,
  (file) => {
    revoke()
    if (file instanceof File) previewUrl.value = URL.createObjectURL(file)
  }
)

function handleFile(file) {
  if (!file) return
  const message = validateImageFile(file)
  if (message) {
    localError.value = message
    emit('invalid', message)
    if (input.value) input.value.value = ''
    return
  }
  localError.value = ''
  emit('update:modelValue', file)
}

function onChange(event) {
  handleFile(event.target.files?.[0])
}

function onDrop(event) {
  dragging.value = false
  handleFile(event.dataTransfer?.files?.[0])
}

function clear() {
  localError.value = ''
  if (input.value) input.value.value = ''
  emit('update:modelValue', null)
}

onBeforeUnmount(revoke)
</script>

<template>
  <div class="image-picker" :class="[`image-picker--${variant}`, { 'is-dragging': dragging, 'has-error': shownError }]">
    <span class="field__label">
      {{ label }}
      <span v-if="required" class="field__required" aria-hidden="true">*</span>
      <span v-else class="field__optional">opcional</span>
    </span>

    <div
      class="image-picker__zone"
      @dragover.prevent="dragging = true"
      @dragleave.prevent="dragging = false"
      @drop.prevent="onDrop"
    >
      <div class="image-picker__preview">
        <img v-if="displayUrl" :src="displayUrl" alt="Vista previa de la fotografía" />
        <UserAvatar v-else-if="variant === 'round'" :name="name || '?'" size="xl" />
        <AppIcon v-else name="image" :size="34" />
      </div>

      <div class="image-picker__body">
        <p class="image-picker__title">
          {{ modelValue ? modelValue.name : displayUrl ? 'Fotografía actual' : 'Arrastra una imagen aquí' }}
        </p>
        <p class="image-picker__hint">JPG, PNG o WEBP · máximo {{ MAX_IMAGE_MB }} MB</p>
        <div class="image-picker__actions">
          <label :for="inputId" class="btn btn--soft btn--sm">
            <AppIcon name="upload" :size="16" />
            {{ displayUrl ? 'Cambiar foto' : 'Elegir foto' }}
          </label>
          <button v-if="modelValue" type="button" class="btn btn--ghost btn--sm" @click="clear">
            {{ currentUrl ? 'Mantener la actual' : 'Quitar' }}
          </button>
        </div>
      </div>

      <input
        :id="inputId"
        ref="input"
        class="visually-hidden"
        type="file"
        :accept="IMAGE_ACCEPT"
        :aria-invalid="Boolean(shownError)"
        :aria-describedby="shownError ? `${inputId}-error` : undefined"
        @change="onChange"
      />
    </div>

    <p v-if="shownError" :id="`${inputId}-error`" class="field__error">
      <AppIcon name="alert-circle" :size="14" /> {{ shownError }}
    </p>
  </div>
</template>
