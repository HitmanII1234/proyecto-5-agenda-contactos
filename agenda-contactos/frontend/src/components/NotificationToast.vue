<script setup>
import AppIcon from './AppIcon.vue'
import { useNotificationsStore } from '@/stores/notifications'

const notifications = useNotificationsStore()

const ICON_BY_TYPE = {
  success: 'check-circle',
  error: 'alert-circle',
  warning: 'alert',
  info: 'info'
}
</script>

<template>
  <div class="toast-region" aria-live="polite" aria-atomic="false">
    <TransitionGroup name="toast">
      <div
        v-for="item in notifications.items"
        :key="item.id"
        class="toast"
        :class="`toast--${item.type}`"
        :role="item.type === 'error' ? 'alert' : 'status'"
      >
        <AppIcon :name="ICON_BY_TYPE[item.type]" :size="20" class="toast__icon" />
        <p class="toast__message">{{ item.message }}</p>
        <button type="button" class="toast__close" aria-label="Cerrar notificación" @click="notifications.remove(item.id)">
          <AppIcon name="x" :size="16" />
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>
