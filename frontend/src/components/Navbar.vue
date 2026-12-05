<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AppIcon from './AppIcon.vue'
import UserAvatar from './UserAvatar.vue'
import { useAuthStore } from '@/stores/auth'

const emit = defineEmits(['toggle-menu'])
const auth = useAuthStore()
const route = useRoute()

const title = computed(() => route.meta.title || 'Libreta')
</script>

<template>
  <header class="navbar">
    <button type="button" class="icon-btn navbar__menu" aria-label="Abrir menú" @click="emit('toggle-menu')">
      <AppIcon name="menu" />
    </button>
    <h1 class="navbar__title">{{ title }}</h1>
    <div class="navbar__actions">
      <RouterLink
        v-if="route.name !== 'crear-contacto'"
        :to="{ name: 'crear-contacto' }"
        class="btn btn--primary btn--sm navbar__add"
      >
        <AppIcon name="plus" :size="17" />
        <span>Nuevo contacto</span>
      </RouterLink>
      <RouterLink :to="{ name: 'perfil' }" class="navbar__avatar" :aria-label="`Perfil de ${auth.username}`">
        <UserAvatar :src="auth.user?.foto" :name="auth.username" size="sm" />
      </RouterLink>
    </div>
  </header>
</template>
