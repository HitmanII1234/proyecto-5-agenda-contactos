<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppIcon from '@/components/AppIcon.vue'
import UserAvatar from '@/components/UserAvatar.vue'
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

const confirmOpen = ref(false)
const deleting = ref(false)

const name = computed(() => (contact.value ? fullName(contact.value) : ''))
const telHref = computed(() => `tel:${(contact.value?.telefono || '').replace(/[^\d+]/g, '')}`)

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

async function remove() {
  if (!contact.value) return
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
        <RouterLink :to="{ name: 'agenda' }" class="back-link">
          <AppIcon name="arrow-left" :size="17" /> Volver a la agenda
        </RouterLink>
        <h2 class="page-header__title">{{ contact ? name : 'Detalle de contacto' }}</h2>
        <p v-if="contact?.fecha_creacion" class="page-header__lead">
          En tu agenda desde el {{ formatDate(contact.fecha_creacion) }}.
        </p>
      </div>

      <div v-if="contact" class="contact-detail__actions">
        <RouterLink
          :to="{ name: 'editar-contacto', params: { id: contact.id } }"
          class="btn btn--primary"
        >
          <AppIcon name="edit" :size="17" /> Editar
        </RouterLink>
        <button type="button" class="btn btn--danger-soft" @click="confirmOpen = true">
          <AppIcon name="trash" :size="17" /> Eliminar
        </button>
      </div>
    </div>

    <LoadingSpinner v-if="loading" block label="Cargando detalle del contacto…" />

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
      <button type="button" class="btn btn--primary" @click="load">
        <AppIcon name="refresh" :size="17" /> Intentar de nuevo
      </button>
    </section>

    <div v-else-if="contact" class="contact-detail">
      <section class="form-panel contact-detail__photo">
        <UserAvatar :src="contact.foto" :name="name" size="xl" />
        <h3 class="contact-detail__name">{{ name }}</h3>
        <p class="contact-detail__sub">{{ contact.email || 'Sin email registrado' }}</p>
        <div class="contact-detail__quick">
          <a :href="telHref" class="btn btn--soft btn--sm">
            <AppIcon name="phone" :size="16" /> Llamar
          </a>
          <a v-if="contact.email" :href="`mailto:${contact.email}`" class="btn btn--soft btn--sm">
            <AppIcon name="mail" :size="16" /> Enviar email
          </a>
        </div>
      </section>

      <section class="form-panel contact-detail__info">
        <h3 class="form-panel__title">Información de contacto</h3>
        <dl class="contact-detail__list">
          <div>
            <dt><AppIcon name="user" :size="16" /> Nombre completo</dt>
            <dd>{{ name }}</dd>
          </div>
          <div>
            <dt><AppIcon name="phone" :size="16" /> Teléfono</dt>
            <dd><a :href="telHref">{{ contact.telefono }}</a></dd>
          </div>
          <div>
            <dt><AppIcon name="mail" :size="16" /> Email</dt>
            <dd>
              <a v-if="contact.email" :href="`mailto:${contact.email}`">{{ contact.email }}</a>
              <span v-else class="contact-detail__empty">No especificado</span>
            </dd>
          </div>
          <div>
            <dt><AppIcon name="map-pin" :size="16" /> Dirección</dt>
            <dd>
              <span v-if="contact.direccion">{{ contact.direccion }}</span>
              <span v-else class="contact-detail__empty">No especificada</span>
            </dd>
          </div>
          <div>
            <dt><AppIcon name="note" :size="16" /> Notas</dt>
            <dd class="contact-detail__notes">
              <span v-if="contact.notas">{{ contact.notas }}</span>
              <span v-else class="contact-detail__empty">Sin notas</span>
            </dd>
          </div>
        </dl>
      </section>
    </div>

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
