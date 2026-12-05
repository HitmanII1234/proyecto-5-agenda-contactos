<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import Sidebar from '@/components/Sidebar.vue'
import Navbar from '@/components/Navbar.vue'
import NotificationToast from '@/components/NotificationToast.vue'

const route = useRoute()
const menuOpen = ref(false)

// Las rutas protegidas usan el diseño de aplicación (sidebar + barra superior)
const useAppLayout = computed(() => Boolean(route.meta.requiresAuth))

watch(() => route.fullPath, () => (menuOpen.value = false))
</script>

<template>
  <div v-if="useAppLayout" class="app-shell">
    <Sidebar :open="menuOpen" @close="menuOpen = false" />
    <div class="app-shell__main">
      <Navbar @toggle-menu="menuOpen = !menuOpen" />
      <main class="app-shell__content">
        <RouterView v-slot="{ Component }">
          <Transition name="page" mode="out-in">
            <component :is="Component" :key="route.fullPath" />
          </Transition>
        </RouterView>
      </main>
    </div>
  </div>

  <RouterView v-else />

  <NotificationToast />
</template>
