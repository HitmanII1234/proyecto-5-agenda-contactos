<script setup>
import { ref } from 'vue'
import AppIcon from '@/components/AppIcon.vue'
import UserAvatar from '@/components/UserAvatar.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()

// Vista previa ilustrativa (no son datos del API)
const previewGroups = [
  {
    letter: 'A',
    people: [
      { name: 'Ana López', detail: '961 123 4567' },
      { name: 'Arturo Méndez', detail: 'arturo@correo.com' }
    ]
  },
  {
    letter: 'C',
    people: [{ name: 'Carla Ruiz', detail: '961 555 0192' }]
  },
  {
    letter: 'D',
    people: [
      { name: 'Diego Torres', detail: 'Tuxtla Gutiérrez' },
      { name: 'Daniela Pérez', detail: '961 870 3321' }
    ]
  }
]
const alphabet = 'ABCDEFGHIJKLMNÑOPQRSTUVWXYZ'.split('')
const activeLetters = new Set(previewGroups.map((g) => g.letter))
const highlighted = ref('A')

const benefits = [
  { icon: 'users', title: 'Todos tus contactos juntos', text: 'Nombre, teléfono, email, dirección y notas en una sola ficha por persona.' },
  { icon: 'camera', title: 'Con su cara', text: 'Cada contacto lleva fotografía. Si falta, se muestran sus iniciales.' },
  { icon: 'search', title: 'Encuentra en segundos', text: 'Busca por nombre, teléfono o email, o salta directo a una letra del índice.' },
  { icon: 'shield', title: 'Sólo tú los ves', text: 'Cada petición se valida con tu token y el servidor nunca muestra contactos de otra cuenta.' },
  { icon: 'devices', title: 'En cualquier pantalla', text: 'Funciona igual en la computadora, la tableta y el celular.' },
  { icon: 'link', title: 'Conecta otro servidor', text: 'Cambia la dirección del API en config.json y recarga. No hay que recompilar.' }
]

const steps = [
  { title: 'Crea tu cuenta', text: 'Elige un nombre de usuario, una contraseña y, si quieres, tu foto.' },
  { title: 'Agrega contactos', text: 'Llena su ficha y sube su fotografía. Puedes editarla cuando quieras.' },
  { title: 'Consulta tu libreta', text: 'Ordena, filtra y busca desde cualquier dispositivo.' }
]
</script>

<template>
  <div class="landing">
    <header class="landing-nav">
      <div class="container landing-nav__inner">
        <RouterLink to="/" class="brand">
          <span class="brand__mark"><AppIcon name="book" :size="20" /></span>
          <span class="brand__name">Libreta</span>
        </RouterLink>
        <nav class="landing-nav__actions">
          <template v-if="auth.isAuthenticated">
            <RouterLink :to="{ name: 'agenda' }" class="btn btn--primary btn--sm">Abrir mi agenda</RouterLink>
          </template>
          <template v-else>
            <RouterLink :to="{ name: 'login' }" class="btn btn--ghost btn--sm">Iniciar sesión</RouterLink>
            <RouterLink :to="{ name: 'registro' }" class="btn btn--primary btn--sm">Crear cuenta</RouterLink>
          </template>
        </nav>
      </div>
    </header>

    <section class="hero container">
      <div class="hero__copy">
        <h1 class="hero__title">La agenda de contactos que cabe en cualquier pantalla.</h1>
        <p class="hero__lead">
          Libreta guarda a las personas que te importan con su foto, teléfono, email y notas,
          ordenadas de la A a la Z como en una agenda de papel.
        </p>
        <div class="hero__cta">
          <template v-if="auth.isAuthenticated">
            <RouterLink :to="{ name: 'agenda' }" class="btn btn--primary btn--lg">Abrir mi agenda</RouterLink>
          </template>
          <template v-else>
            <RouterLink :to="{ name: 'registro' }" class="btn btn--primary btn--lg">Crear cuenta gratis</RouterLink>
            <RouterLink :to="{ name: 'login' }" class="btn btn--outline btn--lg">Ya tengo cuenta</RouterLink>
          </template>
        </div>
        <ul class="hero__facts">
          <li><AppIcon name="check" :size="16" /> Sin anuncios</li>
          <li><AppIcon name="check" :size="16" /> Fotos JPG, PNG o WEBP</li>
          <li><AppIcon name="check" :size="16" /> Tus datos protegidos con token</li>
        </ul>
      </div>

      <!-- Vista previa ilustrativa de la agenda -->
      <div class="book-preview" aria-label="Vista previa de la agenda">
        <div class="book-preview__page">
          <div class="book-preview__head">
            <div>
              <p class="book-preview__hello">Buenas tardes, Luis</p>
              <p class="book-preview__count">128 contactos</p>
            </div>
            <span class="book-preview__add"><AppIcon name="plus" :size="18" /></span>
          </div>
          <div class="book-preview__search">
            <AppIcon name="search" :size="16" />
            <span>Buscar por nombre o teléfono</span>
          </div>
          <div v-for="group in previewGroups" :key="group.letter" class="book-preview__group" :class="{ 'is-current': group.letter === highlighted }">
            <p class="book-preview__letter">{{ group.letter }}</p>
            <div v-for="person in group.people" :key="person.name" class="book-preview__row">
              <UserAvatar :name="person.name" size="sm" />
              <div>
                <strong>{{ person.name }}</strong>
                <span>{{ person.detail }}</span>
              </div>
            </div>
          </div>
        </div>
        <ol class="book-preview__tabs" aria-hidden="true">
          <li
            v-for="letter in alphabet"
            :key="letter"
            :class="{ 'is-filled': activeLetters.has(letter), 'is-current': letter === highlighted }"
            @mouseenter="activeLetters.has(letter) && (highlighted = letter)"
          >
            {{ letter }}
          </li>
        </ol>
      </div>
    </section>

    <section class="benefits">
      <div class="container">
        <h2 class="section-title">Lo que puedes hacer con Libreta</h2>
        <div class="benefits__grid">
          <article v-for="item in benefits" :key="item.title" class="benefit">
            <span class="benefit__icon"><AppIcon :name="item.icon" :size="22" /></span>
            <h3>{{ item.title }}</h3>
            <p>{{ item.text }}</p>
          </article>
        </div>
      </div>
    </section>

    <section class="steps container">
      <h2 class="section-title">Empieza en tres pasos</h2>
      <ol class="steps__list">
        <li v-for="(step, index) in steps" :key="step.title" class="step">
          <span class="step__number">{{ index + 1 }}</span>
          <h3>{{ step.title }}</h3>
          <p>{{ step.text }}</p>
        </li>
      </ol>
    </section>

    <section class="cta-band container">
      <div class="cta-band__inner">
        <div>
          <h2>Tu primera página está en blanco.</h2>
          <p>Crea tu cuenta y agrega tu primer contacto en menos de un minuto.</p>
        </div>
        <RouterLink
          :to="{ name: auth.isAuthenticated ? 'crear-contacto' : 'registro' }"
          class="btn btn--light btn--lg"
        >
          {{ auth.isAuthenticated ? 'Agregar contacto' : 'Crear cuenta' }}
        </RouterLink>
      </div>
    </section>

    <footer class="landing-footer container">
      <span class="brand brand--small">
        <span class="brand__mark"><AppIcon name="book" :size="16" /></span>
        <span class="brand__name">Libreta</span>
      </span>
      <p>Proyecto Full Stack: Vue 3, PHP y MySQL.</p>
    </footer>
  </div>
</template>
