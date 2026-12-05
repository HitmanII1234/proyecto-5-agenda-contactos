<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import AppIcon from '@/components/AppIcon.vue'
import ImagePicker from '@/components/ImagePicker.vue'
import { useAuthStore } from '@/stores/auth'
import { useContactsStore } from '@/stores/contacts'
import { useNotificationsStore } from '@/stores/notifications'
import {
  isValid,
  validateImageFile,
  validatePassword,
  validatePasswordConfirm,
  validateUsername
} from '@/utils/validators'

const auth = useAuthStore()
const contacts = useContactsStore()
const notify = useNotificationsStore()
const router = useRouter()

const form = reactive({ username: '', password: '', confirm: '' })
const foto = ref(null)
const errors = reactive({ username: '', password: '', confirm: '', foto: '' })
const showPassword = ref(false)
const loading = ref(false)
const serverError = ref('')
const successMessage = ref('')
const submitted = ref(false)

const strength = computed(() => {
  const p = form.password
  let score = 0
  if (p.length >= 6) score++
  if (p.length >= 10) score++
  if (/[A-Z]/.test(p) && /[a-z]/.test(p)) score++
  if (/\d/.test(p) && /[^A-Za-z0-9]/.test(p)) score++
  const labels = ['Muy débil', 'Débil', 'Aceptable', 'Buena', 'Fuerte']
  return { score, label: labels[score] }
})

function validate() {
  errors.username = validateUsername(form.username)
  errors.password = validatePassword(form.password)
  errors.confirm = validatePasswordConfirm(form.password, form.confirm)
  errors.foto = validateImageFile(foto.value)
  return isValid(errors)
}

watch([form, foto], () => submitted.value && validate(), { deep: true })

async function submit() {
  submitted.value = true
  serverError.value = ''
  successMessage.value = ''
  if (!validate()) return

  loading.value = true
  try {
    const response = await auth.register({
      nombreDeUsuario: form.username,
      password: form.password,
      foto: foto.value
    })
    successMessage.value = response.message || 'Usuario registrado correctamente'

    // Inicia sesión automáticamente con las mismas credenciales
    try {
      contacts.reset()
      await auth.login(form.username, form.password)
      notify.success(`¡Bienvenido a Libreta, ${auth.username}!`)
      router.replace({ name: 'agenda' })
    } catch {
      notify.success(`${successMessage.value}. Ahora inicia sesión.`)
      router.replace({ name: 'login' })
    }
  } catch (error) {
    serverError.value = error.message || 'No se pudo completar el registro'
    if (error.status === 409) errors.username = error.message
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
        <p class="auth-aside__quote">Abre tu libreta, agrega a tu gente y encuéntrala cuando la necesites.</p>
        <ul class="auth-aside__list">
          <li><AppIcon name="check" :size="18" /> Registro en menos de un minuto</li>
          <li><AppIcon name="camera" :size="18" /> Foto de perfil opcional</li>
          <li><AppIcon name="shield" :size="18" /> Contraseña cifrada en el servidor</li>
        </ul>
      </div>
      <div class="auth-aside__tabs" aria-hidden="true">
        <span v-for="l in 'HIJKLMN'" :key="l">{{ l }}</span>
      </div>
    </aside>

    <main class="auth-main">
      <div class="auth-card auth-card--wide">
        <RouterLink to="/" class="auth-back"><AppIcon name="arrow-left" :size="16" /> Volver al inicio</RouterLink>
        <h1 class="auth-card__title">Crea tu cuenta</h1>
        <p class="auth-card__lead">Sólo necesitas un nombre de usuario y una contraseña.</p>

        <div v-if="serverError" class="alert alert--error" role="alert">
          <AppIcon name="alert-circle" :size="18" />
          <span>{{ serverError }}</span>
        </div>
        <div v-if="successMessage" class="alert alert--success" role="status">
          <AppIcon name="check-circle" :size="18" />
          <span>{{ successMessage }}. Entrando a tu agenda…</span>
        </div>

        <form class="auth-form" novalidate @submit.prevent="submit">
          <div class="field" :class="{ 'has-error': errors.username }">
            <label class="field__label" for="reg-usuario">Nombre de usuario</label>
            <div class="input-icon">
              <AppIcon name="user" :size="17" />
              <input id="reg-usuario" v-model="form.username" class="input" type="text" autocomplete="username" maxlength="50" placeholder="ana_lopez" :aria-invalid="Boolean(errors.username)" />
            </div>
            <p v-if="errors.username" class="field__error"><AppIcon name="alert-circle" :size="14" /> {{ errors.username }}</p>
            <p v-else class="field__hint">Entre 3 y 50 caracteres: letras, números, punto, guion o guion bajo.</p>
          </div>

          <div class="form-grid">
            <div class="field" :class="{ 'has-error': errors.password }">
              <label class="field__label" for="reg-password">Contraseña</label>
              <div class="input-icon input-icon--action">
                <AppIcon name="key" :size="17" />
                <input id="reg-password" v-model="form.password" class="input" :type="showPassword ? 'text' : 'password'" autocomplete="new-password" placeholder="Mínimo 6 caracteres" :aria-invalid="Boolean(errors.password)" />
                <button type="button" class="input-action" :aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'" :aria-pressed="showPassword" @click="showPassword = !showPassword">
                  <AppIcon :name="showPassword ? 'eye-off' : 'eye'" :size="18" />
                </button>
              </div>
              <div v-if="form.password" class="strength" :data-score="strength.score">
                <span class="strength__bar"><span></span></span>
                <span class="strength__label">{{ strength.label }}</span>
              </div>
              <p v-if="errors.password" class="field__error"><AppIcon name="alert-circle" :size="14" /> {{ errors.password }}</p>
            </div>

            <div class="field" :class="{ 'has-error': errors.confirm }">
              <label class="field__label" for="reg-confirm">Confirmar contraseña</label>
              <div class="input-icon">
                <AppIcon name="key" :size="17" />
                <input id="reg-confirm" v-model="form.confirm" class="input" :type="showPassword ? 'text' : 'password'" autocomplete="new-password" placeholder="Repite la contraseña" :aria-invalid="Boolean(errors.confirm)" />
              </div>
              <p v-if="errors.confirm" class="field__error"><AppIcon name="alert-circle" :size="14" /> {{ errors.confirm }}</p>
            </div>
          </div>

          <ImagePicker
            v-model="foto"
            input-id="reg-foto"
            variant="round"
            label="Foto de perfil"
            :name="form.username || '?'"
            :error="errors.foto"
            @invalid="(msg) => (errors.foto = msg)"
          />

          <button type="submit" class="btn btn--primary btn--block btn--lg" :disabled="loading">
            <span v-if="loading" class="spinner spinner--sm spinner--light" aria-hidden="true"></span>
            {{ loading ? 'Creando cuenta…' : 'Crear cuenta' }}
          </button>
        </form>

        <p class="auth-switch">
          ¿Ya tienes cuenta?
          <RouterLink :to="{ name: 'login' }">Inicia sesión</RouterLink>
        </p>
      </div>
    </main>
  </div>
</template>
