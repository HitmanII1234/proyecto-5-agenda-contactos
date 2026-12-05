<script setup>
import { computed } from 'vue'
import AppIcon from './AppIcon.vue'
import UserAvatar from './UserAvatar.vue'
import { fullName } from '@/utils/format'

const props = defineProps({
  contact: { type: Object, required: true },
  layout: { type: String, default: 'grid' } // grid | list
})
const emit = defineEmits(['delete'])

const name = computed(() => fullName(props.contact) || 'Sin nombre')
const telHref = computed(() => `tel:${(props.contact.telefono || '').replace(/[^\d+]/g, '')}`)
</script>

<template>
  <article class="contact-card" :class="`contact-card--${layout}`">
    <RouterLink
      :to="{ name: 'detalle-contacto', params: { id: contact.id } }"
      class="contact-card__main"
      :aria-label="`Ver detalles de ${name}`"
    >
      <UserAvatar :src="contact.foto" :name="name" :size="layout === 'grid' ? 'lg' : 'md'" />
      <div class="contact-card__identity">
        <h3 class="contact-card__name">{{ name }}</h3>
        <p v-if="contact.email" class="contact-card__sub">{{ contact.email }}</p>
        <p v-else class="contact-card__sub contact-card__sub--muted">Sin email</p>
      </div>
    </RouterLink>

    <ul class="contact-card__details">
      <li>
        <AppIcon name="phone" :size="15" />
        <a :href="telHref">{{ contact.telefono }}</a>
      </li>
      <li v-if="contact.direccion">
        <AppIcon name="map-pin" :size="15" />
        <span>{{ contact.direccion }}</span>
      </li>
      <li v-if="contact.notas && layout === 'grid'" class="contact-card__note">
        <AppIcon name="note" :size="15" />
        <span>{{ contact.notas }}</span>
      </li>
    </ul>

    <div class="contact-card__actions">
      <a v-if="contact.email" :href="`mailto:${contact.email}`" class="icon-btn" :aria-label="`Enviar email a ${name}`" title="Enviar email">
        <AppIcon name="mail" :size="17" />
      </a>
      <RouterLink
        :to="{ name: 'editar-contacto', params: { id: contact.id } }"
        class="icon-btn"
        :aria-label="`Editar a ${name}`"
        title="Editar"
      >
        <AppIcon name="edit" :size="17" />
      </RouterLink>
      <button type="button" class="icon-btn icon-btn--danger" :aria-label="`Eliminar a ${name}`" title="Eliminar" @click="emit('delete', contact)">
        <AppIcon name="trash" :size="17" />
      </button>
    </div>
  </article>
</template>
