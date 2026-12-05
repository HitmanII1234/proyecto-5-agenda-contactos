<script setup>
/**
 * Formulario de contacto reutilizado en Crear y Editar.
 * Emite submit({ fields, foto }) sólo cuando la validación local pasa.
 */
import { computed, reactive, ref, watch } from 'vue'
import AppIcon from './AppIcon.vue'
import ImagePicker from './ImagePicker.vue'
import { fullName } from '@/utils/format'
import {
  isValid,
  validateEmail,
  validateImageFile,
  validateMaxLength,
  validatePhone,
  validateRequired
} from '@/utils/validators'

const props = defineProps({
  initial: { type: Object, default: null },
  mode: { type: String, default: 'create' }, // create | edit
  submitting: { type: Boolean, default: false },
  serverErrors: { type: Object, default: () => ({}) }
})
const emit = defineEmits(['submit', 'cancel'])

const fields = reactive({ nombre: '', apellido: '', telefono: '', email: '', direccion: '', notas: '' })
const foto = ref(null)
const errors = reactive({})
const submitted = ref(false)

function fillFrom(contact) {
  Object.keys(fields).forEach((key) => (fields[key] = contact?.[key] ?? ''))
  foto.value = null
}
watch(() => props.initial, fillFrom, { immediate: true })

// Errores por campo devueltos por el Back-End
watch(
  () => props.serverErrors,
  (value) => Object.assign(errors, value || {}),
  { deep: true }
)

const photoRequired = computed(() => props.mode === 'create')
const previewName = computed(() => fullName(fields) || 'Nuevo contacto')

function validate() {
  errors.nombre = validateRequired(fields.nombre, 'El nombre es obligatorio') || validateMaxLength(fields.nombre, 100, 'El nombre')
  errors.apellido = validateMaxLength(fields.apellido, 100, 'El apellido')
  errors.telefono = validatePhone(fields.telefono)
  errors.email = validateEmail(fields.email)
  errors.direccion = validateMaxLength(fields.direccion, 255, 'La dirección')
  errors.notas = validateMaxLength(fields.notas, 5000, 'Las notas')
  errors.foto = validateImageFile(foto.value, { required: photoRequired.value })
  return isValid(errors)
}

// Revalida en vivo después del primer intento de guardar
watch([fields, foto], () => submitted.value && validate(), { deep: true })

function onSubmit() {
  submitted.value = true
  if (!validate()) {
    const first = Object.keys(errors).find((key) => errors[key])
    document.getElementById(`campo-${first}`)?.focus()
    return
  }
  emit('submit', { fields: { ...fields }, foto: foto.value })
}

const notesLeft = computed(() => 5000 - fields.notas.length)
</script>

<template>
  <form class="contact-form" novalidate @submit.prevent="onSubmit">
    <section class="form-panel contact-form__photo">
      <ImagePicker
        v-model="foto"
        input-id="campo-foto"
        variant="round"
        :name="previewName"
        :current-url="initial?.foto || null"
        :required="photoRequired"
        :error="errors.foto"
        @invalid="(msg) => (errors.foto = msg)"
      />
      <p v-if="mode === 'edit'" class="contact-form__photo-note">
        Si no eliges una foto nueva se conserva la actual.
      </p>
    </section>

    <section class="form-panel contact-form__fields">
      <h2 class="form-panel__title">Datos del contacto</h2>

      <div class="form-grid">
        <div class="field" :class="{ 'has-error': errors.nombre }">
          <label class="field__label" for="campo-nombre">Nombre <span class="field__required" aria-hidden="true">*</span></label>
          <input id="campo-nombre" v-model="fields.nombre" class="input" type="text" maxlength="100" autocomplete="given-name" placeholder="Ana" :aria-invalid="Boolean(errors.nombre)" />
          <p v-if="errors.nombre" class="field__error"><AppIcon name="alert-circle" :size="14" /> {{ errors.nombre }}</p>
        </div>

        <div class="field" :class="{ 'has-error': errors.apellido }">
          <label class="field__label" for="campo-apellido">Apellido <span class="field__optional">opcional</span></label>
          <input id="campo-apellido" v-model="fields.apellido" class="input" type="text" maxlength="100" autocomplete="family-name" placeholder="López" />
          <p v-if="errors.apellido" class="field__error"><AppIcon name="alert-circle" :size="14" /> {{ errors.apellido }}</p>
        </div>

        <div class="field" :class="{ 'has-error': errors.telefono }">
          <label class="field__label" for="campo-telefono">Teléfono <span class="field__required" aria-hidden="true">*</span></label>
          <div class="input-icon">
            <AppIcon name="phone" :size="17" />
            <input id="campo-telefono" v-model="fields.telefono" class="input" type="tel" maxlength="20" autocomplete="tel" placeholder="961 123 4567" :aria-invalid="Boolean(errors.telefono)" />
          </div>
          <p v-if="errors.telefono" class="field__error"><AppIcon name="alert-circle" :size="14" /> {{ errors.telefono }}</p>
        </div>

        <div class="field" :class="{ 'has-error': errors.email }">
          <label class="field__label" for="campo-email">Email <span class="field__optional">opcional</span></label>
          <div class="input-icon">
            <AppIcon name="mail" :size="17" />
            <input id="campo-email" v-model="fields.email" class="input" type="email" maxlength="120" autocomplete="email" placeholder="ana@correo.com" :aria-invalid="Boolean(errors.email)" />
          </div>
          <p v-if="errors.email" class="field__error"><AppIcon name="alert-circle" :size="14" /> {{ errors.email }}</p>
        </div>

        <div class="field field--full" :class="{ 'has-error': errors.direccion }">
          <label class="field__label" for="campo-direccion">Dirección <span class="field__optional">opcional</span></label>
          <div class="input-icon">
            <AppIcon name="map-pin" :size="17" />
            <input id="campo-direccion" v-model="fields.direccion" class="input" type="text" maxlength="255" autocomplete="street-address" placeholder="Calle, número, colonia y ciudad" />
          </div>
          <p v-if="errors.direccion" class="field__error"><AppIcon name="alert-circle" :size="14" /> {{ errors.direccion }}</p>
        </div>

        <div class="field field--full" :class="{ 'has-error': errors.notas }">
          <label class="field__label" for="campo-notas">Notas <span class="field__optional">opcional</span></label>
          <textarea id="campo-notas" v-model="fields.notas" class="input textarea" rows="4" maxlength="5000" placeholder="Cumpleaños, cómo se conocieron, datos útiles…"></textarea>
          <p v-if="errors.notas" class="field__error"><AppIcon name="alert-circle" :size="14" /> {{ errors.notas }}</p>
          <p v-else-if="notesLeft < 500" class="field__hint">Quedan {{ notesLeft }} caracteres</p>
        </div>
      </div>

      <div class="form-actions">
        <button type="button" class="btn btn--ghost" :disabled="submitting" @click="emit('cancel')">Cancelar</button>
        <button type="submit" class="btn btn--primary" :disabled="submitting">
          <span v-if="submitting" class="spinner spinner--sm spinner--light" aria-hidden="true"></span>
          <AppIcon v-else name="check" :size="18" />
          {{ submitting ? 'Guardando…' : mode === 'create' ? 'Guardar contacto' : 'Guardar cambios' }}
        </button>
      </div>
    </section>
  </form>
</template>
