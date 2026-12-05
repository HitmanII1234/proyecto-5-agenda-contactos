<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import AppIcon from '@/components/AppIcon.vue'
import ContactForm from '@/components/ContactForm.vue'
import { useContactsStore } from '@/stores/contacts'
import { useNotificationsStore } from '@/stores/notifications'
import { fullName } from '@/utils/format'

const contacts = useContactsStore()
const notify = useNotificationsStore()
const router = useRouter()

const submitting = ref(false)
const serverError = ref('')
const serverErrors = ref({})

async function save({ fields, foto }) {
  submitting.value = true
  serverError.value = ''
  serverErrors.value = {}
  try {
    const result = await contacts.create(fields, foto)
    notify.success(result.message || `${fullName(fields)} se agregó a tu agenda`)
    router.push({ name: 'agenda' })
  } catch (error) {
    serverError.value = error.message || 'No se pudo guardar el contacto'
    serverErrors.value = error.fieldErrors ?? {}
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="page form-page">
    <div class="page-header">
      <RouterLink :to="{ name: 'agenda' }" class="back-link"><AppIcon name="arrow-left" :size="17" /> Volver a la agenda</RouterLink>
      <h2 class="page-header__title">Agregar contacto</h2>
      <p class="page-header__lead">Los campos con <span class="field__required">*</span> son obligatorios, incluida la fotografía.</p>
    </div>

    <div v-if="serverError" class="alert alert--error" role="alert">
      <AppIcon name="alert-circle" :size="18" />
      <span>{{ serverError }}</span>
    </div>

    <ContactForm
      mode="create"
      :submitting="submitting"
      :server-errors="serverErrors"
      @submit="save"
      @cancel="router.push({ name: 'agenda' })"
    />
  </div>
</template>
