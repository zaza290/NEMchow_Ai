<template>
  <div class="min-h-screen bg-nc-base text-slate-900 selection:bg-blue-100 dark:bg-slate-950 dark:text-white font-sans">
    <div class="flex min-h-screen">
      <!-- Desktop sidebar -->
      <div class="hidden lg:block">
        <Sidebar
          v-model:collapsed="collapsed"
          :items="navItems"
          brand-title="NEMChow AI"
          brand-subtitle="Admin Console"
          :brand-icon="brand.brand.admin"
        >
          <template #extra>
            <div class="pt-6 pb-2">
              <div v-if="!collapsed" class="px-4 mb-3 text-[9px] font-black text-nc-sidebar-text/60 uppercase tracking-[0.25em]">Global Systems</div>
              <Link
                :href="route('stores.index')"
                class="group flex items-center gap-4 rounded-xl px-4 py-3.5 text-nc-sidebar-text/85 transition-colors hover:bg-nc-sidebar-hover hover:text-white active:scale-[0.98]"
              >
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/10 text-lg transition-transform duration-300 group-hover:scale-110 group-hover:bg-white/15" aria-hidden="true">
                  <BrandIcon :value="icons.nav.publicPortal" class="h-full w-full text-lg" />
                </div>
                <span v-if="!collapsed" class="truncate text-[11px] font-bold uppercase tracking-[0.15em]">Public Portal</span>
              </Link>
            </div>
          </template>

          <template #footer>
            <div v-if="!collapsed" class="mb-4 flex items-center gap-3 px-1">
              <div class="relative">
                <UserAvatar :src="admin?.avatar" :name="adminName" class="h-11 w-11 rounded-xl bg-white/20" />
                <div class="absolute -bottom-1 -right-1 h-3.5 w-3.5 rounded-full border-2 border-nc-sidebar bg-emerald-400"></div>
              </div>
              <div class="min-w-0">
                <div class="truncate text-xs font-black text-white">{{ adminName }}</div>
                <div class="mt-0.5 text-[9px] font-black uppercase tracking-widest text-nc-sidebar-text/70">Super Administrator</div>
              </div>
            </div>
            <button
              type="button"
              class="flex w-full items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/10 py-3.5 text-[10px] font-black uppercase tracking-[0.2em] text-nc-sidebar-text transition-colors hover:border-rose-400 hover:bg-rose-500 hover:text-white"
              @click="confirmLogout"
            >
              <i class="bi" :class="icons.ui.logout" aria-hidden="true"></i>
              <span v-if="!collapsed">Sign Out</span>
            </button>
          </template>
        </Sidebar>
      </div>

      <!-- Main column -->
      <div class="flex min-w-0 flex-1 flex-col">
        <TopBar :title="title" subtitle="System Management Console" @open-menu="drawerOpen = true">
          <template #actions>
            <div class="hidden items-center gap-2 rounded-xl border border-slate-200/60 bg-white px-4 py-2.5 sm:flex dark:border-slate-800/60 dark:bg-slate-900">
              <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
              <span class="text-[10px] font-black uppercase tracking-[0.15em] text-slate-500 dark:text-slate-400">Gateway Online</span>
            </div>

            <button
              type="button"
              class="flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200/60 bg-white text-lg text-slate-600 transition-colors hover:bg-slate-50 active:scale-90 dark:border-slate-800/60 dark:bg-slate-900 dark:text-yellow-400 dark:hover:bg-slate-800"
              :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
              @click="toggleDark"
            >
              <i class="bi" :class="isDark ? icons.ui.lightMode : icons.ui.darkMode" aria-hidden="true"></i>
            </button>

            <div ref="notificationMenu" class="relative">
              <button
                type="button"
                class="relative flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200/60 bg-white text-lg text-slate-600 transition-colors hover:bg-slate-50 active:scale-90 dark:border-slate-800/60 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                aria-label="Admin notifications"
                :aria-expanded="notificationsOpen"
                aria-controls="admin-notifications"
                @click="notificationsOpen = !notificationsOpen"
              >
                <i class="bi text-lg" :class="icons.ui.notifications" aria-hidden="true"></i>
                <span
                  v-if="pendingOrderCount > 0"
                  class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[9px] font-black text-white"
                  aria-label="Pending orders"
                >
                  {{ pendingOrderCount > 99 ? '99+' : pendingOrderCount }}
                </span>
              </button>
              <div
                v-if="notificationsOpen"
                id="admin-notifications"
                class="absolute right-0 z-[80] mt-3 w-80 overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
              >
                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3 dark:border-slate-800">
                  <div>
                    <p class="text-xs font-black text-slate-900 dark:text-white">Pending orders</p>
                    <p class="mt-0.5 text-[10px] font-bold text-slate-400">{{ pendingOrderCount }} need attention</p>
                  </div>
                  <i class="bi text-lg text-nc-accent-text" :class="icons.ui.notifications" aria-hidden="true"></i>
                </div>
                <div v-if="pendingOrders.length" class="max-h-72 overflow-y-auto">
                  <Link
                    v-for="order in pendingOrders"
                    :key="order.id"
                    :href="route('admin.orders.index')"
                    class="block border-b border-slate-100 px-4 py-3 transition-colors last:border-0 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800"
                    @click="notificationsOpen = false"
                  >
                    <p class="truncate text-xs font-black text-slate-800 dark:text-slate-100">
                      Order {{ order.order_number || `#${order.id}` }}
                    </p>
                    <p class="mt-1 truncate text-[10px] font-medium text-slate-500 dark:text-slate-400">
                      {{ order.customer_name }} · {{ order.store_name }}
                    </p>
                  </Link>
                </div>
                <p v-else class="px-4 py-5 text-center text-xs font-medium text-slate-400">No pending orders.</p>
                <Link
                  :href="route('admin.orders.index')"
                  class="block bg-slate-50 px-4 py-3 text-center text-[10px] font-black uppercase tracking-widest text-nc-accent-text hover:bg-nc-accent-soft dark:bg-slate-950"
                  @click="notificationsOpen = false"
                >
                  View all orders
                </Link>
              </div>
            </div>

            <div class="hidden flex-col text-right sm:flex">
              <div class="text-[9px] font-black uppercase tracking-[0.25em] text-slate-400">Local Time</div>
              <div class="text-xs font-black tracking-tight text-slate-900 dark:text-white">{{ currentDate }}</div>
            </div>
          </template>
        </TopBar>

        <!-- Flash Messages -->
        <transition-group
          enter-active-class="transition ease-out duration-500"
          enter-from-class="opacity-0 -translate-y-12 scale-95"
          enter-to-class="opacity-100 translate-y-0 scale-100"
          leave-active-class="transition ease-in duration-300"
          leave-from-class="opacity-100 translate-y-0 scale-100"
          leave-to-class="opacity-0 -translate-y-12 scale-95"
          class="fixed top-24 left-1/2 z-[60] w-full max-w-md -translate-x-1/2 space-y-4 px-6 pointer-events-none"
        >
          <div v-if="$page.props.flash?.success" key="success" class="pointer-events-auto flex items-center justify-between gap-6 rounded-xl border border-slate-200/60 bg-white px-6 py-4 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center gap-4">
              <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-xl dark:bg-emerald-500/10">
                <i class="bi text-emerald-600 dark:text-emerald-400" :class="icons.ui.success" aria-hidden="true"></i>
              </div>
              <div>
                <p class="text-[11px] font-black uppercase tracking-widest text-slate-900 dark:text-white">Operation Success</p>
                <p class="mt-0.5 text-[10px] font-bold text-slate-400">{{ $page.props.flash.success }}</p>
              </div>
            </div>
            <a v-if="$page.props.flash.order_id" :href="route('orders.receipt', $page.props.flash.order_id)" target="_blank" class="rounded-xl bg-nc-accent px-5 py-2.5 text-[9px] font-black uppercase tracking-widest text-white transition-colors hover:bg-nc-accent-hover">
              Receipt
            </a>
          </div>
        </transition-group>

        <!-- Content Area -->
        <main class="flex-1 px-4 py-6 pb-24 sm:px-8 lg:pb-10">
          <slot />
        </main>
      </div>
    </div>

    <!-- Mobile drawer -->
    <transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div v-if="drawerOpen" class="fixed inset-0 z-[140] bg-slate-950/50 lg:hidden" @click.self="drawerOpen = false">
        <div class="absolute left-0 top-0 h-full w-[280px] bg-nc-sidebar p-4">
          <Sidebar
            :items="navItems"
            brand-title="NEMChow AI"
            brand-subtitle="Admin Console"
            :brand-icon="brand.brand.admin"
            class="!p-0 [&>div]:border-0"
          >
            <template #footer>
              <button
                type="button"
                class="flex w-full items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/10 py-3.5 text-[10px] font-black uppercase tracking-[0.2em] text-nc-sidebar-text transition-colors hover:border-rose-400 hover:bg-rose-500 hover:text-white"
                @click="drawerOpen = false; confirmLogout()"
              >
                <i class="bi" :class="icons.ui.logout" aria-hidden="true"></i>
                <span>Sign Out</span>
              </button>
            </template>
          </Sidebar>
        </div>
      </div>
    </transition>

    <!-- NEMChow AI assistant -->
    <AiChatWidget />
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { Link, usePage, router } from '@inertiajs/vue3'
import Sidebar from '@/Components/Sidebar.vue'
import TopBar from '@/Components/TopBar.vue'
import BrandIcon from '@/Components/BrandIcon.vue'
import UserAvatar from '@/Components/UserAvatar.vue'
import AiChatWidget from '@/Components/AiChatWidget.vue'
import { icons } from '@/config/icons'
import { brand } from '@/config/brand'

const props = defineProps({
  title: { type: String, default: 'Dashboard' },
  pendingCount: { type: Number, default: 0 },
})

const collapsed = ref(false)
const drawerOpen = ref(false)
const isDark = ref(false)
const notificationsOpen = ref(false)
const notificationMenu = ref(null)
let notificationRefreshInterval = null
const page = usePage()
const admin = computed(() => page.props.auth?.user || null)
const adminNotifications = computed(() => page.props.adminNotifications || {})
const pendingOrderCount = computed(() => adminNotifications.value.pending_count ?? props.pendingCount)
const pendingOrders = computed(() => adminNotifications.value.pending_orders || [])

const toggleDark = () => {
  isDark.value = !isDark.value
  localStorage.setItem('theme', isDark.value ? 'dark' : 'light')
  updateDarkMode()
}

const updateDarkMode = () => {
  if (isDark.value) {
    document.documentElement.classList.add('dark')
  } else {
    document.documentElement.classList.remove('dark')
  }
}

const closeNotificationsOnOutsideClick = (event) => {
  if (notificationMenu.value && !notificationMenu.value.contains(event.target)) {
    notificationsOpen.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', closeNotificationsOnOutsideClick)
  notificationRefreshInterval = window.setInterval(() => {
    router.reload({ only: ['adminNotifications'] })
  }, 30000)

  // Initialize theme from localStorage or system preference
  const savedTheme = localStorage.getItem('theme')
  if (savedTheme) {
    isDark.value = savedTheme === 'dark'
  } else {
    isDark.value = window.matchMedia('(prefers-color-scheme: dark)').matches
  }
  updateDarkMode()

  // Safety check for Laravel Echo
  if (window.Echo) {
    window.Echo.private('admin.orders')
      .listen('.order.updated', (e) => {
        // Refresh the page data for admin
        router.reload({ only: ['adminNotifications', 'orders', 'recent_walk_in', 'stats'] })
        console.log('Admin: Order status updated', e.order)
      })
      .listen('.order.placed', (e) => {
        // Refresh data and maybe show a toast notification
        router.reload({ only: ['adminNotifications', 'orders', 'recent_walk_in', 'stats'] })
        console.log('Admin: New order placed!', e.order)
        // Here you could trigger a toast notification library
      })
  }
})

onUnmounted(() => {
  document.removeEventListener('click', closeNotificationsOnOutsideClick)
  if (notificationRefreshInterval) {
    window.clearInterval(notificationRefreshInterval)
  }

  if (window.Echo) {
    window.Echo.leave('admin.orders')
  }
})

const navItems = computed(() => [
  { label: 'Dashboard', route: 'admin.dashboard', icon: icons.nav.dashboard, url: '/admin/dashboard' },
  { label: 'Stores', route: 'admin.stores.index', icon: icons.nav.stores, url: '/admin/stores' },
  { label: 'Orders', route: 'admin.orders.index', icon: icons.nav.orders, url: '/admin/orders', badge: pendingOrderCount.value },
  { label: 'Customer Feedback', route: 'admin.feedback.index', icon: icons.ui.star, url: '/admin/feedback' },
  { label: 'Payments', route: 'admin.payments.index', icon: icons.nav.payments, url: '/admin/payments' },
  { label: 'Income per Store', route: 'admin.income-per-store.index', icon: icons.nav.income, url: '/admin/income-per-store' },
  { label: 'Accounts', route: 'admin.users.index', icon: icons.nav.users, url: '/admin/users' },
  { label: 'Face Sign-in', route: 'admin.face-sign-in.index', icon: icons.auth.shield, url: '/admin/face-sign-in' },
])

const adminName = computed(() => page.props.auth?.user?.name || 'Admin')

const confirmLogout = () => {
  if (confirm('Are you sure you want to exit?')) {
    router.post(route('logout'))
  }
}

const currentDate = computed(() => {
  return new Date().toLocaleDateString('en-US', {
    weekday: 'short',
    month: 'short',
    day: 'numeric',
    year: 'numeric'
  })
})
</script>
