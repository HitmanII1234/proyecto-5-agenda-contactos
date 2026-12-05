<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import AppIcon from '@/components/AppIcon.vue'
import UserAvatar from '@/components/UserAvatar.vue'
import ImagePicker from '@/components/ImagePicker.vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import { useAuthStore } from '@/stores/auth'
import { useContactsStore } from '@/stores/contacts'
import { useNotificationsStore } from '@/stores/notifications'
import { formatDate } from '@/utils/format'
import { isValid, validateImageFile, validatePassword, validatePasswordConfirm, validateUsername } from '@/utils/validators'

const auth = useAuthStore()
const contacts = useContactsStore()
const notify = useNotificationsStore()
const router = useRouter()

const form = reactive({ username: '', password: '', confirm: '' })
const foto = ref(null)
const errors = reactive({ username: '', password: '', confirm: '', foto: '' })
const showPassword = ref(false)
const saving = ref(false)
const serverError = ref('')
const successMessage = ref('')
const loadError = ref('')

const confirmLogout = ref(false)
const loggingOut = ref(false)

watch(
  () => auth.user?.nombre_de_usuario,
  (value) => {
    if (value && !form.username) form.username = value
  },
  { immediate: true }
)

const registered = computed(() => formatDate(auth.user?.fecha_registro))
const totalContacts = computed(() => (contacts.loaded ? contacts.total : auth.user?.total_contactos))

const dirty = computed(
  () => form.username.trim() !== (auth.user?.nombre_de_usuario ?? '') || Boolean(form.password) || Boolean(foto.value)
)

function validate() {
  errors.username = validateUsername(form.username)
  errors.password = validatePassword(form.password, { required: false })
  errors.confirm = form.password ? validatePasswordConfirm(form.password, form.confirm) : ''
  errors.foto = validateImageFile(foto.value)
  return isValid(errors)
}

async function save() {
  serverError.value = ''
  successMessage.value = ''
  if (!validate()) return
  if (!dirty.value) {
    notify.info('No hay cambios para guardar')
    return
  }

  saving.value = true
  try {
    const usernameChanged = form.username.trim() !== auth.user?.nombre_de_usuario
    const response = await auth.updateProfile({
      nombreDeUsuario: usernameChanged ? form.username : '',
      password: form.password,
      foto: foto.value
    })
    successMessage.value = response.message || 'Perfil actualizado correctamente'
    notify.success(successMessage.value)
    form.username = auth.user?.nombre_de_usuario ?? form.username
    form.password = ''
    form.confirm = ''
    foto.value = null
  } catch (error) {
    serverError.value = error.message || 'No se pudo actualizar el perfil'
    if (error.status === 409) errors.username = error.message
  } finally {
    saving.value = false
  }
}

function resetForm() {
  form.username = auth.user?.nombre_de_usuario ?? ''
  form.password = ''
  form.confirm = ''
  foto.value = null
  Object.keys(errors).forEach((k) => (errors[k] = ''))
  serverError.value = ''
}

async function logout() {
  loggingOut.value = true
  await auth.logout()
  contacts.reset()
  loggingOut.value = false
  notify.info('Cerraste sesión. ¡Hasta pronto!')
  router.push({ name: 'login' })
}

onMounted(async () => {
  try {
    await auth.fetchProfile()
    if (!form.username) form.username = auth.user?.nombre_de_usuario ?? ''
  } catch (error) {
    if (error.status !== 401) loadError.value = error.message
  }
})
</script>

<template>
  <div class="page profile-page">
    <section class="profile-card">
      <div class="profile-card__band" aria-hidden="true">
        <span v-for="l in 'ABCDEFGHIJKL'" :key="l">{{ l }}</span>
      </div>
      <div class="profile-card__body">
        <UserAvatar :src="auth.user?.foto" :name="auth.username" size="xl" class="profile-card__avatar" />
        <h2 class="profile-card__name">{{ auth.username }}</h2>
        <p v-if="registered" class="profile-card__meta"><AppIcon name="calendar" :size="15" /> Miembro desde el {{ registered }}</p>
        <LoadingSpinner v-else-if="auth.profileLoading" size="sm" label="Cargando perfil" />

        <dl class="profile-card__facts">
          <div>
            <dt>Contactos</dt>
            <dd>{{ totalContacts ?? '—' }}</dd>
          </div>
          <div>
            <dt>ID de usuario</dt>
            <dd>{{ auth.user?.id ?? '—' }}</dd>
          </div>
        </dl>

        <p v-if="loadError" class="alert alert--warning"><AppIcon name="alert" :size="16" /> {{ loadError }}</p>

        <button type="button" class="btn btn--danger-soft btn--block" @click="confirmLogout = true">
          <AppIcon name="logout" :size="17" /> Cerrar sesión
        </button>
      </div>
    </section>

    <section class="form-panel profile-form">
      <h2 class="form-panel__title">Editar perfil</h2>
      <p class="form-panel__lead">Cambia tu nombre de usuario, tu contraseña o tu foto. Lo que dejes igual no se modifica.</p>

      <div v-if="serverError" class="alert alert--error" role="alert">
        <AppIcon name="alert-circle" :size="18" /> <span>{{ serverError }}</span>
      </div>
      <div v-if="successMessage && !dirty" class="alert alert--success" role="status">
        <AppIcon name="check-circle" :size="18" /> <span>{{ successMessage }}</span>
      </div>

      <form novalidate class="profile-form__form" @submit.prevent="save">
        <ImagePicker
          v-model="foto"
          input-id="perfil-foto"
          variant="round"
          label="Foto de perfil"
          :name="auth.username"
          :current-url="auth.user?.foto || null"
          :error="errors.foto"
          @invalid="(msg) => (errors.foto = msg)"
        />

        <div class="field" :class="{ 'has-error': errors.username }">
          <label class="field__label" for="perfil-usuario">Nombre de usuario</label>
          <div class="input-icon">
            <AppIcon name="user" :size="17" />
            <input id="perfil-usuario" v-model="form.username" class="input" type="text" maxlength="50" autocomplete="username" :aria-invalid="Boolean(errors.username)" />
          </div>
          <p v-if="errors.username" class="field__error"><AppIcon name="alert-circle" :size="14" /> {{ errors.username }}</p>
        </div>

        <div class="form-grid">
          <div class="field" :class="{ 'has-error': errors.password }">
            <label class="field__label" for="perfil-password">Nueva contraseña <span class="field__optional">opcional</span></label>
            <div class="input-icon input-icon--action">
              <AppIcon name="key" :size="17" />
              <input id="perfil-password" v-model="form.password" class="input" :type="showPassword ? 'text' : 'password'" autocomplete="new-password" placeholder="Déjala vacía para no cambiarla" :aria-invalid="Boolean(errors.password)" />
              <button type="button" class="input-action" :aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'" :aria-pressed="showPassword" @click="showPassword = !showPassword">
                <AppIcon :name="showPassword ? 'eye-off' : 'eye'" :size="18" />
              </button>
            </div>
            <p v-if="errors.password" class="field__error"><AppIcon name="alert-circle" :size="14" /> {{ errors.password }}</p>
          </div>
          <div class="field" :class="{ 'has-error': errors.confirm }">
            <label class="field__label" for="perfil-confirm">Confirmar contraseña</label>
            <div class="input-icon">
              <AppIcon name="key" :size="17" />
              <input id="perfil-confirm" v-model="form.confirm" class="input" :type="showPassword ? 'text' : 'password'" autocomplete="new-password" :disabled="!form.password" :aria-invalid="Boolean(errors.confirm)" />
            </div>
            <p v-if="errors.confirm" class="field__error"><AppIcon name="alert-circle" :size="14" /> {{ errors.confirm }}</p>
          </div>
        </div>

        <div class="form-actions">
          <button type="button" class="btn btn--ghost" :disabled="saving || !dirty" @click="resetForm">Descartar cambios</button>
          <button type="submit" class="btn btn--primary" :disabled="saving">
            <span v-if="saving" class="spinner spinner--sm spinner--light" aria-hidden="true"></span>
            <AppIcon v-else name="check" :size="18" />
            {{ saving ? 'Guardando…' : 'Guardar cambios' }}
          </button>
        </div>
      </form>
    </section>

    <ConfirmDialog
      :open="confirmLogout"
      title="¿Cerrar sesión?"
      message="Tu token se invalidará en el servidor y tendrás que iniciar sesión de nuevo."
      confirm-text="Cerrar sesión"
      :loading="loggingOut"
      @confirm="logout"
      @cancel="confirmLogout = false"
    />
  </div>
</template>
