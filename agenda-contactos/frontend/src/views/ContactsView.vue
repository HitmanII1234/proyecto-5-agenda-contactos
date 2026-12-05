<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import AppIcon from '@/components/AppIcon.vue'
import UserAvatar from '@/components/UserAvatar.vue'
import ContactCard from '@/components/ContactCard.vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import { useAuthStore } from '@/stores/auth'
import { useContactsStore } from '@/stores/contacts'
import { useNotificationsStore } from '@/stores/notifications'
import { compareText, fullName, greeting, indexLetter, parseDate } from '@/utils/format'
import { readStorage, writeStorage } from '@/utils/storage'

const auth = useAuthStore()
const contacts = useContactsStore()
const notify = useNotificationsStore()

const search = ref('')
const sort = ref('az')
const filter = ref('todos')
const layout = ref(readStorage('libreta_vista', 'grid') === 'list' ? 'list' : 'grid')
watch(layout, (value) => writeStorage('libreta_vista', value))

const toDelete = ref(null)
const deleting = ref(false)

const ALPHABET = 'ABCDEFGHIJKLMNÑOPQRSTUVWXYZ#'.split('')

const FILTERS = [
  { value: 'todos', label: 'Todos' },
  { value: 'email', label: 'Con email' },
  { value: 'direccion', label: 'Con dirección' },
  { value: 'notas', label: 'Con notas' }
]

const SORTS = [
  { value: 'az', label: 'Nombre (A-Z)' },
  { value: 'za', label: 'Nombre (Z-A)' },
  { value: 'recientes', label: 'Agregados recientemente' },
  { value: 'antiguos', label: 'Agregados primero' }
]

function normalize(text) {
  return (text ?? '').toString().normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase()
}

const filtered = computed(() => {
  const term = normalize(search.value.trim())
  const digits = search.value.replace(/\D/g, '')

  let list = contacts.items.filter((c) => {
    if (filter.value !== 'todos' && !c[filter.value]) return false
    if (!term) return true
    const haystack = normalize([c.nombre, c.apellido, c.email, c.direccion, c.notas].join(' '))
    return haystack.includes(term) || (digits.length >= 3 && c.telefono.replace(/\D/g, '').includes(digits))
  })

  const byName = (a, b) => compareText(fullName(a), fullName(b))
  const byDate = (a, b) => (parseDate(a.fecha_creacion)?.getTime() ?? 0) - (parseDate(b.fecha_creacion)?.getTime() ?? 0) || Number(a.id) - Number(b.id)

  list = [...list]
  if (sort.value === 'az') list.sort(byName)
  if (sort.value === 'za') list.sort((a, b) => byName(b, a))
  if (sort.value === 'recientes') list.sort((a, b) => byDate(b, a))
  if (sort.value === 'antiguos') list.sort(byDate)
  return list
})

// Agrupado por letra sólo cuando el orden es alfabético
const grouped = computed(() => sort.value === 'az' || sort.value === 'za')
const groups = computed(() => {
  if (!grouped.value) return [{ letter: null, items: filtered.value }]
  const map = new Map()
  filtered.value.forEach((c) => {
    const letter = indexLetter(c.nombre)
    if (!map.has(letter)) map.set(letter, [])
    map.get(letter).push(c)
  })
  return [...map.entries()].map(([letter, items]) => ({ letter, items }))
})
const lettersPresent = computed(() => new Set(groups.value.map((g) => g.letter)))

function jumpTo(letter) {
  if (!lettersPresent.value.has(letter)) return
  document.getElementById(`letra-${letter}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

const hasFilters = computed(() => search.value.trim() !== '' || filter.value !== 'todos')
function clearFilters() {
  search.value = ''
  filter.value = 'todos'
}

async function load() {
  try {
    await contacts.fetchAll()
  } catch (error) {
    if (error?.status !== 401) notify.error(error.message)
  }
}

async function confirmDelete() {
  if (!toDelete.value) return
  deleting.value = true
  try {
    const name = fullName(toDelete.value)
    const result = await contacts.remove(toDelete.value.id)
    notify.success(result.message || `${name} se eliminó de tu agenda`)
    toDelete.value = null
  } catch (error) {
    notify.error(error.message || 'No se pudo eliminar el contacto')
  } finally {
    deleting.value = false
  }
}

const hello = computed(() => greeting())
const firstLoad = computed(() => contacts.loading && !contacts.loaded)

onMounted(load)
</script>

<template>
  <div class="page contacts-page">
    <!-- Encabezado de bienvenida -->
    <section class="welcome">
      <UserAvatar :src="auth.user?.foto" :name="auth.username" size="lg" />
      <div class="welcome__text">
        <p class="welcome__hello">{{ hello }},</p>
        <h2 class="welcome__name">{{ auth.username || 'bienvenido' }}</h2>
        <p class="welcome__summary">
          <template v-if="contacts.loaded">
            Tienes <strong>{{ contacts.total }}</strong> {{ contacts.total === 1 ? 'contacto guardado' : 'contactos guardados' }}.
          </template>
          <template v-else>Cargando tu agenda…</template>
        </p>
      </div>
      <RouterLink :to="{ name: 'crear-contacto' }" class="btn btn--primary welcome__cta">
        <AppIcon name="plus" :size="18" /> Agregar contacto
      </RouterLink>
    </section>

    <!-- Estadísticas -->
    <section class="stats" aria-label="Resumen de la agenda">
      <div class="stat stat--main">
        <span class="stat__icon"><AppIcon name="users" :size="20" /></span>
        <span class="stat__value">{{ contacts.stats.total }}</span>
        <span class="stat__label">Contactos en total</span>
      </div>
      <div class="stat">
        <span class="stat__icon"><AppIcon name="calendar" :size="20" /></span>
        <span class="stat__value">{{ contacts.stats.thisMonth }}</span>
        <span class="stat__label">Agregados este mes</span>
      </div>
      <div class="stat">
        <span class="stat__icon"><AppIcon name="mail" :size="20" /></span>
        <span class="stat__value">{{ contacts.stats.withEmail }}</span>
        <span class="stat__label">Con email</span>
      </div>
      <div class="stat">
        <span class="stat__icon"><AppIcon name="camera" :size="20" /></span>
        <span class="stat__value">{{ contacts.stats.withPhoto }}</span>
        <span class="stat__label">Con fotografía</span>
      </div>
    </section>

    <!-- Barra de herramientas -->
    <section class="toolbar" aria-label="Buscar y ordenar">
      <div class="toolbar__search input-icon">
        <AppIcon name="search" :size="18" />
        <input v-model="search" class="input" type="search" placeholder="Buscar por nombre, teléfono, email o dirección" aria-label="Buscar contactos" />
      </div>
      <div class="toolbar__controls">
        <label class="select-wrap">
          <AppIcon name="sort" :size="17" />
          <span class="visually-hidden">Ordenar por</span>
          <select v-model="sort" class="select">
            <option v-for="option in SORTS" :key="option.value" :value="option.value">{{ option.label }}</option>
          </select>
        </label>
        <div class="segmented" role="group" aria-label="Tipo de vista">
          <button type="button" :class="{ 'is-active': layout === 'grid' }" :aria-pressed="layout === 'grid'" aria-label="Vista en tarjetas" @click="layout = 'grid'">
            <AppIcon name="grid" :size="17" />
          </button>
          <button type="button" :class="{ 'is-active': layout === 'list' }" :aria-pressed="layout === 'list'" aria-label="Vista en lista" @click="layout = 'list'">
            <AppIcon name="list" :size="17" />
          </button>
        </div>
      </div>
      <div class="chips" role="group" aria-label="Filtrar contactos">
        <button
          v-for="option in FILTERS"
          :key="option.value"
          type="button"
          class="chip"
          :class="{ 'is-active': filter === option.value }"
          :aria-pressed="filter === option.value"
          @click="filter = option.value"
        >
          {{ option.label }}
        </button>
      </div>
    </section>

    <!-- Estados -->
    <section v-if="firstLoad" class="skeleton-grid" aria-busy="true">
      <div v-for="n in 6" :key="n" class="skeleton-card">
        <span class="skeleton skeleton--circle"></span>
        <span class="skeleton skeleton--line"></span>
        <span class="skeleton skeleton--line skeleton--short"></span>
      </div>
      <LoadingSpinner class="visually-hidden" label="Cargando contactos…" />
    </section>

    <section v-else-if="contacts.error && !contacts.loaded" class="state state--error">
      <span class="state__icon"><AppIcon name="alert-circle" :size="30" /></span>
      <h3>No pudimos cargar tus contactos</h3>
      <p>{{ contacts.error }}</p>
      <button type="button" class="btn btn--primary" @click="load">
        <AppIcon name="refresh" :size="17" /> Intentar de nuevo
      </button>
    </section>

    <section v-else-if="contacts.loaded && contacts.total === 0" class="state state--empty">
      <div class="empty-book" aria-hidden="true">
        <span v-for="l in 'ABC'" :key="l">{{ l }}</span>
      </div>
      <h3>Tu libreta está en blanco</h3>
      <p>Agrega a la primera persona: con su nombre, teléfono y foto es suficiente.</p>
      <RouterLink :to="{ name: 'crear-contacto' }" class="btn btn--primary">
        <AppIcon name="user-plus" :size="18" /> Agregar mi primer contacto
      </RouterLink>
    </section>

    <section v-else-if="contacts.loaded && filtered.length === 0" class="state">
      <span class="state__icon"><AppIcon name="search" :size="28" /></span>
      <h3>Ningún contacto coincide</h3>
      <p>Prueba con otra palabra o quita los filtros activos.</p>
      <button v-if="hasFilters" type="button" class="btn btn--soft" @click="clearFilters">Quitar filtros</button>
    </section>

    <section v-else class="directory" :class="{ 'directory--indexed': grouped }">
      <div class="directory__content">
        <p class="directory__meta">
          <span v-if="hasFilters">{{ filtered.length }} de {{ contacts.total }} contactos</span>
          <span v-else>{{ filtered.length }} contactos</span>
          <LoadingSpinner v-if="contacts.loading" size="sm" label="Actualizando" />
        </p>

        <div v-for="group in groups" :key="group.letter ?? 'todos'" class="letter-group">
          <h3 v-if="group.letter" :id="`letra-${group.letter}`" class="letter-group__letter">{{ group.letter }}</h3>
          <div class="contacts-grid" :class="`contacts-grid--${layout}`">
            <ContactCard
              v-for="contact in group.items"
              :key="contact.id"
              :contact="contact"
              :layout="layout"
              @delete="toDelete = $event"
            />
          </div>
        </div>
      </div>

      <!-- Índice alfabético tipo pestañas de agenda -->
      <nav v-if="grouped" class="alpha-index" aria-label="Índice alfabético">
        <button
          v-for="letter in ALPHABET"
          :key="letter"
          type="button"
          :disabled="!lettersPresent.has(letter)"
          :aria-label="`Ir a la letra ${letter}`"
          @click="jumpTo(letter)"
        >
          {{ letter }}
        </button>
      </nav>
    </section>

    <ConfirmDialog
      :open="Boolean(toDelete)"
      danger
      title="¿Eliminar este contacto?"
      confirm-text="Eliminar"
      :loading="deleting"
      @confirm="confirmDelete"
      @cancel="toDelete = null"
    >
      Se eliminará a <strong>{{ toDelete ? fullName(toDelete) : '' }}</strong> y su fotografía. Esta acción no se puede deshacer.
    </ConfirmDialog>
  </div>
</template>
