<template>
  <div ref="root" class="relative">
    <button
      type="button"
      class="relative flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-lg text-slate-600 transition-colors hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
      aria-label="Order notifications"
      :aria-expanded="isOpen"
      aria-controls="customer-order-notifications"
      @click="toggle"
    >
      <i class="bi bi-bell" aria-hidden="true"></i>
      <span
        v-if="unreadCount > 0"
        class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[9px] font-black text-white ring-2 ring-white dark:ring-slate-900"
        :aria-label="`${unreadCount} unread order notifications`"
      >{{ unreadCount > 99 ? '99+' : unreadCount }}</span>
    </button>

    <section
      v-if="isOpen"
      id="customer-order-notifications"
      class="absolute right-0 z-[130] mt-3 w-[min(22rem,calc(100vw-1.5rem))] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900"
      aria-label="Order notifications"
    >
      <header class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3 dark:border-slate-800">
        <div>
          <h2 class="text-sm font-black text-slate-900 dark:text-white">Order updates</h2>
          <p class="mt-0.5 text-[10px] font-semibold text-slate-500 dark:text-slate-400">
            {{ unreadCount ? `${unreadCount} unread` : 'You are all caught up' }}
          </p>
        </div>
        <button
          v-if="unreadCount > 0"
          type="button"
          class="rounded-lg px-2 py-1 text-[10px] font-black text-nc-accent-text hover:bg-nc-accent-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
          :disabled="updatingAll"
          @click="markAllRead"
        >{{ updatingAll ? 'Updating…' : 'Mark all read' }}</button>
      </header>

      <div v-if="loading" class="px-4 py-8 text-center text-xs font-semibold text-slate-500 dark:text-slate-400">Loading order updates…</div>
      <div v-else-if="error" class="px-4 py-6 text-center text-xs font-semibold text-rose-600 dark:text-rose-400">{{ error }}</div>
      <div v-else-if="notifications.length" class="max-h-[min(65vh,28rem)] overflow-y-auto">
        <article
          v-for="notification in notifications"
          :key="notification.id"
          class="flex items-start gap-3 border-b border-slate-100 px-4 py-3 last:border-0 dark:border-slate-800"
          :class="notification.read_at ? '' : 'bg-blue-50/70 dark:bg-blue-500/5'"
        >
          <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" :class="notification.read_at ? 'bg-transparent' : 'bg-rose-500'" aria-hidden="true"></span>
          <button type="button" class="min-w-0 flex-1 text-left" @click="openNotification(notification)">
            <span class="block truncate text-xs font-black text-slate-900 dark:text-slate-100">{{ notification.title }}</span>
            <span class="mt-1 block text-xs leading-relaxed text-slate-600 dark:text-slate-300">{{ notification.message }}</span>
            <span class="mt-1.5 block text-[10px] font-semibold text-slate-500 dark:text-slate-400">
              {{ notification.order_number || `Order #${notification.order_id}` }}<template v-if="notification.status"> · {{ notification.status }}</template>
            </span>
            <time v-if="notification.created_at" class="mt-1 block text-[10px] text-slate-400 dark:text-slate-500" :datetime="notification.created_at">{{ formatDate(notification.created_at) }}</time>
          </button>
          <button
            v-if="!notification.read_at"
            type="button"
            class="shrink-0 rounded-md px-2 py-1 text-[10px] font-bold text-slate-500 hover:bg-white hover:text-nc-accent-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 dark:text-slate-400 dark:hover:bg-slate-800"
            :aria-label="`Mark ${notification.order_number || 'order notification'} as read`"
            @click="markRead(notification)"
          >Read</button>
        </article>
      </div>
      <p v-else class="px-4 py-8 text-center text-xs font-medium text-slate-500 dark:text-slate-400">No order updates yet.</p>
    </section>
  </div>
</template>

<script setup>
import { onMounted, onUnmounted, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import axios from 'axios'

const emit = defineEmits(['count-updated'])
const props = defineProps({ initialCount: { type: Number, default: 0 } })
const root = ref(null)
const isOpen = ref(false)
const loading = ref(false)
const error = ref('')
const unreadCount = ref(Number(props.initialCount) || 0)
const notifications = ref([])
const updatingAll = ref(false)
let refreshTimer = null

watch(() => props.initialCount, (count) => {
  unreadCount.value = Number(count) || 0
})

const updateCount = (count) => {
  unreadCount.value = Math.max(0, Number(count) || 0)
  emit('count-updated', unreadCount.value)
}

const refresh = async () => {
  loading.value = notifications.value.length === 0
  error.value = ''
  try {
    const { data } = await axios.get(route('customer.notifications.index'))
    notifications.value = Array.isArray(data.notifications) ? data.notifications : []
    updateCount(data.unread_count)
  } catch {
    error.value = 'Order updates are unavailable right now. Please try again.'
  } finally {
    loading.value = false
  }
}

const toggle = async () => {
  isOpen.value = !isOpen.value
  if (isOpen.value) {
    await refresh()
    refreshTimer = window.setInterval(refresh, 30000)
  } else if (refreshTimer) {
    window.clearInterval(refreshTimer)
    refreshTimer = null
  }
}

const markRead = async (notification) => {
  try {
    const { data } = await axios.patch(route('customer.notifications.read', notification.id))
    notification.read_at = new Date().toISOString()
    updateCount(data.unread_count)
    router.reload({ only: ['unreadOrderNotifications'], preserveScroll: true })
  } catch {
    error.value = 'That notification could not be marked as read. Please try again.'
  }
}

const markAllRead = async () => {
  updatingAll.value = true
  try {
    const { data } = await axios.patch(route('customer.notifications.read-all'))
    const readAt = new Date().toISOString()
    notifications.value.forEach((notification) => { notification.read_at ||= readAt })
    updateCount(data.unread_count)
    router.reload({ only: ['unreadOrderNotifications'], preserveScroll: true })
  } catch {
    error.value = 'Notifications could not be marked as read. Please try again.'
  } finally {
    updatingAll.value = false
  }
}

const openNotification = async (notification) => {
  if (!notification.read_at) await markRead(notification)
  isOpen.value = false
  if (refreshTimer) window.clearInterval(refreshTimer)
  refreshTimer = null
  router.visit(route('orders.show', notification.order_id))
}

const formatDate = (date) => {
  const value = new Date(date)
  return Number.isNaN(value.getTime()) ? '' : value.toLocaleString()
}

const handleOutsideClick = (event) => {
  if (isOpen.value && root.value && !root.value.contains(event.target)) {
    isOpen.value = false
    if (refreshTimer) window.clearInterval(refreshTimer)
    refreshTimer = null
  }
}

const handleOrderUpdate = () => {
  if (isOpen.value) refresh()
}

onMounted(() => {
  document.addEventListener('click', handleOutsideClick)
  window.addEventListener('customer-order-notification-updated', handleOrderUpdate)
})

onUnmounted(() => {
  document.removeEventListener('click', handleOutsideClick)
  window.removeEventListener('customer-order-notification-updated', handleOrderUpdate)
  if (refreshTimer) window.clearInterval(refreshTimer)
})
</script>
