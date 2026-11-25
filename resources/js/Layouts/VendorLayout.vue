<template>
  <div class="min-h-screen bg-nc-base text-slate-900 selection:bg-blue-100 dark:bg-slate-950 dark:text-white">
    <div class="flex min-h-screen">
      <!-- Desktop sidebar -->
      <div class="hidden lg:block">
        <Sidebar
          v-model:collapsed="collapsed"
          :items="navItems"
          brand-title="NEMChow AI"
          brand-subtitle="Vendor Console"
          :brand-icon="brand.brand.vendor"
        >
          <template #footer>
            <div v-if="!collapsed" class="mb-4 flex items-center gap-3 px-1">
              <Link
                :href="route('vendor.profile.edit')"
                class="relative flex min-w-0 flex-1 items-center gap-3 rounded-xl p-1.5 transition-colors hover:bg-white/10"
                aria-label="Open my profile"
              >
                <UserAvatar :src="user?.avatar" :name="userName" class="h-11 w-11 rounded-xl bg-white/20" />
                <div
                  class="absolute -bottom-1 -right-1 h-3.5 w-3.5 rounded-full border-2 border-nc-sidebar"
                  :class="storeOpen ? 'bg-emerald-400' : 'bg-slate-400'"
                ></div>
                <div class="min-w-0">
                  <div class="truncate text-xs font-black text-white">{{ userName }}</div>
                  <div class="mt-0.5 truncate text-[9px] font-black uppercase tracking-widest text-nc-sidebar-text/70">
                    {{ storeName || 'Vendor' }}
                  </div>
                </div>
              </Link>
            </div>
            <button
              type="button"
              class="flex w-full items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/10 py-3.5 text-[10px] font-black uppercase tracking-[0.2em] text-nc-sidebar-text transition-colors hover:border-rose-400 hover:bg-rose-500 hover:text-white"
              @click="showLogout = true"
            >
              <i class="bi" :class="icons.ui.logout" aria-hidden="true"></i>
              <span v-if="!collapsed">Sign Out</span>
            </button>
          </template>
        </Sidebar>
      </div>

      <!-- Main column -->
      <div class="flex min-w-0 flex-1 flex-col">
        <TopBar :title="title" :subtitle="storeName || 'Vendor workspace'" @open-menu="drawerOpen = true">
          <template #actions>
            <div class="hidden items-center gap-2 rounded-xl border border-slate-200/60 bg-white px-4 py-2.5 sm:flex dark:border-slate-800/60 dark:bg-slate-900">
              <span class="h-2 w-2 rounded-full" :class="storeOpen ? 'bg-emerald-500' : 'bg-slate-300'"></span>
              <span class="text-[10px] font-black uppercase tracking-[0.15em] text-slate-500 dark:text-slate-400">
                {{ storeOpen ? 'Store open' : 'Store closed' }}
              </span>
            </div>

            <button
              type="button"
              class="flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200/60 bg-white text-lg text-slate-600 transition-colors hover:bg-slate-50 active:scale-90 dark:border-slate-800/60 dark:bg-slate-900 dark:text-yellow-400 dark:hover:bg-slate-800"
              :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
              @click="toggleDark"
            >
              <i class="bi" :class="isDark ? icons.ui.lightMode : icons.ui.darkMode" aria-hidden="true"></i>
            </button>

            <Link
              :href="route('vendor.profile.edit')"
              class="rounded-xl text-sm active:scale-90"
              :aria-label="`Signed in as ${userName}`"
            >
              <UserAvatar :src="user?.avatar" :name="userName" class="h-11 w-11 rounded-xl bg-nc-accent" />
            </Link>
          </template>
        </TopBar>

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
            brand-subtitle="Vendor Console"
            :brand-icon="brand.brand.vendor"
            class="!p-0 [&>div]:border-0"
          >
            <template #footer>
              <button
                type="button"
                class="flex w-full items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/10 py-3.5 text-[10px] font-black uppercase tracking-[0.2em] text-nc-sidebar-text transition-colors hover:border-rose-400 hover:bg-rose-500 hover:text-white"
                @click="drawerOpen = false; showLogout = true"
              >
                <i class="bi" :class="icons.ui.logout" aria-hidden="true"></i>
                <span>Sign Out</span>
              </button>
            </template>
          </Sidebar>
        </div>
      </div>
    </transition>

    <ConfirmDialog
      v-model="showLogout"
      variant="primary"
      :icon="icons.ui.logout"
      title="Ready to sign out?"
      message="You will be returned to the vendor login page."
      confirm-label="Yes, sign out"
      cancel-label="Stay here"
      @confirm="logout"
    />

    <Toast />

    <AiChatWidget />
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import Sidebar from '@/Components/Sidebar.vue'
import TopBar from '@/Components/TopBar.vue'
import UserAvatar from '@/Components/UserAvatar.vue'
import ConfirmDialog from '@/Components/ConfirmDialog.vue'
import Toast from '@/Components/Toast.vue'
import AiChatWidget from '@/Components/AiChatWidget.vue'
import { icons } from '@/config/icons'
import { brand } from '@/config/brand'

const props = defineProps({
  title: { type: String, default: 'Dashboard' },
  store: { type: Object, default: () => ({}) },
})

const page = usePage()
const collapsed = ref(false)
const drawerOpen = ref(false)
const showLogout = ref(false)
const isDark = ref(false)

const user = computed(() => page.props.auth?.user || null)
const userName = computed(() => user.value?.name || 'Vendor')

// Store summary comes from the page props when a controller provides it,
// otherwise we fall back to the signed-in user's linked store name.
const storeName = computed(() => props.store?.name || user.value?.store?.name || '')
const storeOpen = computed(() => props.store?.is_open !== false)
const storeId = computed(() => props.store?.id || user.value?.store_id || null)

const navItems = computed(() => [
  { label: 'Dashboard', route: 'vendor.dashboard', icon: icons.nav.dashboard },
  { label: 'POS Terminal', route: 'vendor.pos.index', icon: icons.nav.pos },
  { label: 'Orders', route: 'vendor.orders.index', icon: icons.nav.orders },
  { label: 'Inventory', route: 'vendor.inventory.index', icon: icons.nav.inventory },
  { label: 'Menu', route: 'vendor.menu.index', icon: icons.nav.menu },
  { label: 'Reports', route: 'vendor.reports.index', icon: icons.nav.reports },
  { label: 'Store Settings', route: 'vendor.settings.index', icon: icons.nav.settings },
  { label: 'My Profile', route: 'vendor.profile.edit', icon: icons.nav.profile },
])

const toggleDark = () => {
  isDark.value = !isDark.value
  applyTheme()
  localStorage.setItem('theme', isDark.value ? 'dark' : 'light')
}

const applyTheme = () => {
  document.documentElement.classList.toggle('dark', isDark.value)
}

const logout = () => {
  showLogout.value = false
  router.post(route('logout'), {}, {
    preserveState: false,
  })
}

let echoChannelName = null
let echoChannel = null

const subscribe = () => {
  if (!storeId.value || !window.Echo) return

  echoChannelName = `store.${storeId.value}`
  echoChannel = window.Echo.private(echoChannelName)

  const refresh = () => router.reload({ only: ['orders', 'stats', 'recent_orders', 'counts', 'recent_walk_in'] })

  echoChannel
    .listen('.order.placed', refresh)
    .listen('.order.updated', refresh)
}

const unsubscribe = () => {
  if (echoChannelName && window.Echo) {
    window.Echo.leave(echoChannelName)
  }
  echoChannelName = null
  echoChannel = null
}

onMounted(() => {
  const saved = localStorage.getItem('theme')
  isDark.value = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches
  applyTheme()
})

watch(storeId, () => {
  unsubscribe()
  subscribe()
}, { immediate: true })

onUnmounted(unsubscribe)
</script>
