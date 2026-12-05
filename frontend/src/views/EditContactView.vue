<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppIcon from '@/components/AppIcon.vue'
import ContactForm from '@/components/ContactForm.vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import { useContactsStore } from '@/stores/contacts'
import { useNotificationsStore } from '@/stores/notifications'
import { formatDate, fullName } from '@/utils/format'

const props = defineProps({
  id: { type: String, required: true }
})

const contacts = useContactsStore()
const notify = useNotificationsStore()
const router = useRouter()

const contact = ref(null)
const loading = ref(true)
const loadError = ref('')
const notFound = ref(false)

const submitting = ref(false)
const serverError = ref('')
const serverErrors = ref({})

const confirmOpen = ref(false)
const deleting = ref(false)

const name = computed(() => (contact.value ? fullName(contact.value) : ''))

async function load() {
  loading.value = true
  loadError.value = ''
  notFound.value = false
  try {
    contact.value = await contacts.fetchOne(props.id)
  } catch (error) {
    if (error.status === 404 || error.status === 403) notFound.value = true
    else if (error.status !== 401) loadError.value = error.message || 'No se pudo cargar el contacto'
  } finally {
    loading.value = false
  }
}

async function save({ fields, foto }) {
  submitting.value = true
  serverError.value = ''
  serverErrors.value = {}
  try {
    const result = await contacts.update(contact.value.id, fields, foto)
    notify.success(result.message || 'Cambios guardados')
    router.push({ name: 'detalle-contacto', params: { id: contact.value.id } })
  } catch (error) {
    serverError.value = error.message || 'No se pudieron guardar los cambios'
    serverErrors.value = error.fieldErrors ?? {}
  } finally {
    submitting.value = false
  }
}

async function remove() {
  deleting.value = true
  try {
    const result = await contacts.remove(contact.value.id)
    notify.success(result.message || `${name.value} se eliminó de tu agenda`)
    confirmOpen.value = false
    router.push({ name: 'agenda' })
  } catch (error) {
    notify.error(error.message || 'No se pudo eliminar el contacto')
  } finally {
    deleting.value = false
  }
}

onMounted(load)
</script>

<template>
  <div class="page form-page">
    <div class="page-header page-header--split">
      <div>
        <RouterLink
          :to="contact ? { name: 'detalle-contacto', params: { id: contact.id } } : { name: 'agenda' }"
          class="back-link"
        >
          <AppIcon name="arrow-left" :size="17" /> {{ contact ? 'Volver al detalle' : 'Volver a la agenda' }}
        </RouterLink>
        <h2 class="page-header__title">{{ contact ? `Editar a ${name}` : 'Editar contacto' }}</h2>
        <p v-if="contact?.fecha_creacion" class="page-header__lead">En tu agenda desde el {{ formatDate(contact.fecha_creacion) }}.</p>
      </div>
      <button v-if="contact" type="button" class="btn btn--danger-soft" @click="confirmOpen = true">
        <AppIcon name="trash" :size="17" /> Eliminar contacto
      </button>
    </div>

    <LoadingSpinner v-if="loading" block label="Cargando datos del contacto…" />

    <section v-else-if="notFound" class="state">
      <span class="state__icon"><AppIcon name="search" :size="28" /></span>
      <h3>Este contacto no existe</h3>
      <p>Puede que se haya eliminado o que no pertenezca a tu cuenta.</p>
      <RouterLink :to="{ name: 'agenda' }" class="btn btn--primary">Ir a mi agenda</RouterLink>
    </section>

    <section v-else-if="loadError" class="state state--error">
      <span class="state__icon"><AppIcon name="alert-circle" :size="30" /></span>
      <h3>No pudimos cargar el contacto</h3>
      <p>{{ loadError }}</p>
      <button type="button" class="btn btn--primary" @click="load"><AppIcon name="refresh" :size="17" /> Intentar de nuevo</button>
    </section>

    <template v-else-if="contact">
      <div v-if="serverError" class="alert alert--error" role="alert">
        <AppIcon name="alert-circle" :size="18" />
        <span>{{ serverError }}</span>
      </div>
      <ContactForm
        mode="edit"
        :initial="contact"
        :submitting="submitting"
        :server-errors="serverErrors"
        @submit="save"
        @cancel="router.push({ name: 'detalle-contacto', params: { id: contact.id } })"
      />
    </template>

    <ConfirmDialog
      :open="confirmOpen"
      danger
      title="¿Eliminar este contacto?"
      confirm-text="Eliminar"
      :loading="deleting"
      @confirm="remove"
      @cancel="confirmOpen = false"
    >
      Se eliminará a <strong>{{ name }}</strong> y su fotografía. Esta acción no se puede deshacer.
    </ConfirmDialog>
  </div>
</template>
