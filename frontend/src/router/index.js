import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import HomeView from '@/views/HomeView.vue'

const routes = [
  {
    path: '/',
    name: 'inicio',
    component: HomeView,
    meta: { title: 'Agenda de contactos' }
  },
  {
    path: '/login',
    name: 'login',
    component: () => import('@/views/LoginView.vue'),
    meta: { guestOnly: true, title: 'Iniciar sesión' }
  },
  {
    path: '/registro',
    name: 'registro',
    component: () => import('@/views/RegisterView.vue'),
    meta: { guestOnly: true, title: 'Crear cuenta' }
  },
  {
    path: '/agenda',
    name: 'agenda',
    component: () => import('@/views/ContactsView.vue'),
    meta: { requiresAuth: true, title: 'Mi agenda' }
  },
  {
    path: '/agenda/crear',
    name: 'crear-contacto',
    component: () => import('@/views/CreateContactView.vue'),
    meta: { requiresAuth: true, title: 'Nuevo contacto' }
  },
  {
    path: '/agenda/:id',
    name: 'detalle-contacto',
    component: () => import('@/views/ContactDetailView.vue'),
    props: true,
    meta: { requiresAuth: true, title: 'Detalle del contacto' }
  },
  {
    path: '/agenda/:id/editar',
    name: 'editar-contacto',
    component: () => import('@/views/EditContactView.vue'),
    props: true,
    meta: { requiresAuth: true, title: 'Editar contacto' }
  },
  {
    path: '/perfil',
    name: 'perfil',
    component: () => import('@/views/ProfileView.vue'),
    meta: { requiresAuth: true, title: 'Mi perfil' }
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: { name: 'inicio' }
  }
]

const router = createRouter({
  // BASE_URL = "/" en desarrollo y "/<repositorio>/" en GitHub Pages
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
  scrollBehavior(to, from, savedPosition) {
    return savedPosition || { top: 0 }
  }
})

router.beforeEach((to) => {
  const auth = useAuthStore()

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }
  if (to.meta.guestOnly && auth.isAuthenticated) {
    return { name: 'agenda' }
  }
  return true
})

router.afterEach((to) => {
  document.title = to.meta.title ? `${to.meta.title} · Libreta` : 'Libreta'
})

export default router
