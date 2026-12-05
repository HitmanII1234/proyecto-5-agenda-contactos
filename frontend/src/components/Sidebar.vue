<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import AppIcon from './AppIcon.vue'
import UserAvatar from './UserAvatar.vue'
import ConfirmDialog from './ConfirmDialog.vue'
import { useAuthStore } from '@/stores/auth'
import { useContactsStore } from '@/stores/contacts'
import { useNotificationsStore } from '@/stores/notifications'

defineProps({
  open: { type: Boolean, default: false }
})
const emit = defineEmits(['close'])

const auth = useAuthStore()
const contacts = useContactsStore()
const notify = useNotificationsStore()
const router = useRouter()

const confirmLogout = ref(false)
const loggingOut = ref(false)

const links = [
  { to: { name: 'agenda' }, label: 'Mi agenda', icon: 'users', exact: true },
  { to: { name: 'crear-contacto' }, label: 'Nuevo contacto', icon: 'user-plus', exact: true },
  { to: { name: 'perfil' }, label: 'Mi perfil', icon: 'user', exact: true }
]

async function logout() {
  loggingOut.value = true
  await auth.logout()
  contacts.reset()
  loggingOut.value = false
  confirmLogout.value = false
  emit('close')
  notify.info('Cerraste sesión. ¡Hasta pronto!')
  router.push({ name: 'login' })
}
</script>

<template>
  <div class="sidebar-overlay" :class="{ 'is-open': open }" @click="emit('close')"></div>

  <aside class="sidebar" :class="{ 'is-open': open }" aria-label="Navegación principal">
    <div class="sidebar__top">
      <RouterLink :to="{ name: 'agenda' }" class="brand" @click="emit('close')">
        <span class="brand__mark"><AppIcon name="book" :size="20" /></span>
        <span class="brand__name">Libreta</span>
      </RouterLink>
      <button type="button" class="icon-btn sidebar__close" aria-label="Cerrar menú" @click="emit('close')">
        <AppIcon name="x" />
      </button>
    </div>

    <nav class="sidebar__nav">
      <RouterLink
        v-for="link in links"
        :key="link.label"
        :to="link.to"
        class="sidebar__link"
        exact-active-class="is-active"
        @click="emit('close')"
      >
        <AppIcon :name="link.icon" :size="19" />
        <span>{{ link.label }}</span>
        <span v-if="link.icon === 'users' && contacts.loaded" class="sidebar__count">{{ contacts.total }}</span>
      </RouterLink>
    </nav>

    <div class="sidebar__footer">
      <RouterLink :to="{ name: 'perfil' }" class="sidebar__user" @click="emit('close')">
        <UserAvatar :src="auth.user?.foto" :name="auth.username" size="sm" />
        <span class="sidebar__user-text">
          <strong>{{ auth.username || 'Mi cuenta' }}</strong>
          <small>Ver perfil</small>
        </span>
      </RouterLink>
      <button type="button" class="sidebar__link sidebar__logout" @click="confirmLogout = true">
        <AppIcon name="logout" :size="19" />
        <span>Cerrar sesión</span>
      </button>
    </div>
  </aside>

  <ConfirmDialog
    :open="confirmLogout"
    title="¿Cerrar sesión?"
    message="Tu token se invalidará en el servidor y tendrás que iniciar sesión de nuevo."
    confirm-text="Cerrar sesión"
    :loading="loggingOut"
    @confirm="logout"
    @cancel="confirmLogout = false"
  />
</template>
