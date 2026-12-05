<script setup>
defineProps({
  label: { type: String, default: 'Cargando…' },
  size: { type: String, default: 'md' }, // sm | md | lg
  block: { type: Boolean, default: false } // centrado con espacio vertical
})
</script>

<template>
  <div class="spinner-wrap" :class="{ 'spinner-wrap--block': block }" role="status" aria-live="polite">
    <span class="spinner" :class="`spinner--${size}`" aria-hidden="true"></span>
    <span v-if="label" class="spinner-wrap__label">{{ label }}</span>
  </div>
</template>
