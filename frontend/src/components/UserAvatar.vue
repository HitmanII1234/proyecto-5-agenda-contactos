<script setup>
/** Avatar con fotografía; si no hay o falla la carga, muestra iniciales. */
import { computed, ref, watch } from 'vue'
import { initials } from '@/utils/format'

const props = defineProps({
  src: { type: String, default: null },
  name: { type: String, default: '' },
  size: { type: String, default: 'md' } // xs | sm | md | lg | xl
})

const failed = ref(false)
watch(() => props.src, () => (failed.value = false))

const showImage = computed(() => Boolean(props.src) && !failed.value)
const letters = computed(() => initials(props.name))

// Color estable por nombre para que cada contacto conserve su tono
const tone = computed(() => {
  let hash = 0
  for (const char of props.name || '?') hash = (hash * 31 + char.charCodeAt(0)) >>> 0
  return `tone-${hash % 6}`
})
</script>

<template>
  <span class="avatar" :class="[`avatar--${size}`, showImage ? '' : tone]">
    <img v-if="showImage" :src="src" :alt="`Foto de ${name}`" loading="lazy" @error="failed = true" />
    <span v-else class="avatar__initials" aria-hidden="true">{{ letters }}</span>
  </span>
</template>
