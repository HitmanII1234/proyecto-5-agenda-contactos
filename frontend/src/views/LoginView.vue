<script setup>
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppIcon from '@/components/AppIcon.vue'
import { useAuthStore } from '@/stores/auth'
import { useContactsStore } from '@/stores/contacts'
import { useNotificationsStore } from '@/stores/notifications'
import { isValid } from '@/utils/validators'

const auth = useAuthStore()
const contacts = useContactsStore()
const notify = useNotificationsStore()
const router = useRouter()
const route = useRoute()

const form = reactive({ username: '', password: '' })
const errors = reactive({ username: '', password: '' })
const showPassword = ref(false)
const loading = ref(false)
const serverError = ref('')

function validate() {
  // En el login sólo se exige que los campos no estén vacíos ni excedan el largo de la BD:
  // el Back-End de otro equipo podría tener reglas distintas para sus usuarios.
  const username = form.username.trim()
  errors.username = !username
    ? 'Escribe tu nombre de usuario'
    : username.length > 50
      ? 'El nombre de usuario no puede superar 50 caracteres'
      : ''
  errors.password = !form.password
    ? 'Escribe tu contraseña'
    : form.password.length > 255
      ? 'La contraseña es demasiado larga'
      : ''
  return isValid(errors)
}

async function submit() {
  serverError.value = ''
  if (!validate()) return

  loading.value = true
  try {
    contacts.reset()
    await auth.login(form.username, form.password)
    notify.success(`¡Hola de nuevo, ${auth.username}!`)
    const redirect = typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/') ? route.query.redirect : '/agenda'
    router.replace(redirect)
  } catch (error) {
    serverError.value = error.message || 'No se pudo iniciar sesión'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="auth-page">
    <aside class="auth-aside">
      <RouterLink to="/" class="brand brand--light">
        <span class="brand__mark"><AppIcon name="book" :size="20" /></span>
        <span class="brand__name">Libreta</span>
      </RouterLink>
      <div class="auth-aside__body">
        <p class="auth-aside__quote">“Cada nombre en la agenda es una conversación que puedes retomar.”</p>
        <ul class="auth-aside__list">
          <li><AppIcon name="users" :size="18" /> Tus contactos con foto y notas</li>
          <li><AppIcon name="search" :size="18" /> Búsqueda e índice alfabético</li>
          <li><AppIcon name="shield" :size="18" /> Acceso protegido con token</li>
        </ul>
      </div>
      <div class="auth-aside__tabs" aria-hidden="true">
        <span v-for="l in 'ABCDEFG'" :key="l">{{ l }}</span>
      </div>
    </aside>

    <main class="auth-main">
      <div class="auth-card">
        <RouterLink to="/" class="auth-back"><AppIcon name="arrow-left" :size="16" /> Volver al inicio</RouterLink>
        <h1 class="auth-card__title">Inicia sesión</h1>
        <p class="auth-card__lead">Entra con tu nombre de usuario para abrir tu agenda.</p>

        <div v-if="serverError" class="alert alert--error" role="alert">
          <AppIcon name="alert-circle" :size="18" />
          <span>{{ serverError }}</span>
        </div>

        <form class="auth-form" novalidate @submit.prevent="submit">
          <div class="field" :class="{ 'has-error': errors.username }">
            <label class="field__label" for="login-usuario">Nombre de usuario</label>
            <div class="input-icon">
              <AppIcon name="user" :size="17" />
              <input
                id="login-usuario"
                v-model="form.username"
                class="input"
                type="text"
                autocomplete="username"
                maxlength="50"
                placeholder="tu_usuario"
                autofocus
                :aria-invalid="Boolean(errors.username)"
              />
            </div>
            <p v-if="errors.username" class="field__error"><AppIcon name="alert-circle" :size="14" /> {{ errors.username }}</p>
          </div>

          <div class="field" :class="{ 'has-error': errors.password }">
            <label class="field__label" for="login-password">Contraseña</label>
            <div class="input-icon input-icon--action">
              <AppIcon name="key" :size="17" />
              <input
                id="login-password"
                v-model="form.password"
                class="input"
                :type="showPassword ? 'text' : 'password'"
                autocomplete="current-password"
                placeholder="Tu contraseña"
                :aria-invalid="Boolean(errors.password)"
              />
              <button
                type="button"
                class="input-action"
                :aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                :aria-pressed="showPassword"
                @click="showPassword = !showPassword"
              >
                <AppIcon :name="showPassword ? 'eye-off' : 'eye'" :size="18" />
              </button>
            </div>
            <p v-if="errors.password" class="field__error"><AppIcon name="alert-circle" :size="14" /> {{ errors.password }}</p>
          </div>

          <button type="submit" class="btn btn--primary btn--block btn--lg" :disabled="loading">
            <span v-if="loading" class="spinner spinner--sm spinner--light" aria-hidden="true"></span>
            {{ loading ? 'Entrando…' : 'Iniciar sesión' }}
          </button>
        </form>

        <p class="auth-switch">
          ¿Todavía no tienes cuenta?
          <RouterLink :to="{ name: 'registro' }">Crea una aquí</RouterLink>
        </p>
      </div>
    </main>
  </div>
</template>
