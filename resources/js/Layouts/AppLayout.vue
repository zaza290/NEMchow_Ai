<template>
  <div class="app-root min-h-screen bg-slate-50 dark:bg-slate-900 transition-colors duration-300 pb-20 md:pb-0">
    <!-- Desktop Top Navbar (Hidden on Mobile) -->
    <nav class="hidden md:block sticky top-0 z-50 transition-all duration-300 bg-white/80 dark:bg-slate-800/80 border-b border-slate-100 dark:border-slate-700/50">
      <div class="container mx-auto px-6">
        <div class="flex items-center justify-between h-20">
          <Link :href="route('stores.index')" class="flex items-center gap-3 group">
            <div class="w-12 h-12 bg-blue-600 rounded-2xl flex items-center justify-center group-hover:rotate-12 transition-transform duration-300">
              <BrandIcon :value="brand.brand.customer" label="NEMChow AI" class="h-full w-full text-2xl" />
            </div>
            <div>
              <div class="text-[clamp(1.125rem,2vw,1.5rem)] font-black text-slate-900 dark:text-white tracking-tighter leading-none">NEMChow AI</div>
              <div class="text-[clamp(0.625rem,1vw,0.75rem)] font-black text-blue-600 dark:text-blue-400 uppercase tracking-[0.2em] mt-1">Campus Food AI</div>
            </div>
          </Link>

          <div class="flex items-center gap-6 lg:gap-8">
            <Link :href="route('stores.index')" class="text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 hover:text-nc-accent-text hover:bg-nc-accent-soft rounded-lg px-3 py-2 transition-colors" :class="{ 'text-nc-accent-text bg-nc-accent-soft': route().current('stores.*') }">Stores</Link>
            <Link :href="route('orders.index')" class="relative text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 hover:text-nc-accent-text hover:bg-nc-accent-soft rounded-lg px-3 py-2 transition-colors" :class="{ 'text-nc-accent-text bg-nc-accent-soft': route().current('orders.*') }"><span>Orders</span><span v-if="unreadOrderNotifications > 0" class="absolute right-1 top-1 h-2.5 w-2.5 rounded-full bg-rose-500 ring-2 ring-white dark:ring-slate-800" aria-label="Unread order notifications"></span></Link>
            <CustomerNotificationBell v-if="isCustomer" :initial-count="unreadOrderNotifications" @count-updated="unreadOrderNotifications = $event" />

            <button @click="toggleDark" class="w-10 h-10 rounded-xl flex items-center justify-center text-xl transition-all hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-600 dark:text-yellow-400">
              <i class="bi" :class="isDark ? icons.ui.lightMode : icons.ui.darkMode" aria-hidden="true"></i>
            </button>

            <div v-if="user" class="relative">
              <button @click="dropdownOpen = !dropdownOpen" class="flex items-center gap-3 p-1 rounded-2xl hover:bg-slate-100 dark:hover:bg-slate-700 transition-all active:scale-95 group">
                <UserAvatar :src="user?.avatar" :name="userName" class="h-10 w-10 rounded-xl bg-blue-600" />
                <i class="bi bi-caret-down-fill text-slate-400 text-xs transition-transform duration-300" :class="{ 'rotate-180': dropdownOpen }" aria-hidden="true"></i>
              </button>

              <transition enter-active-class="transition ease-out duration-200" enter-from-class="opacity-0 translate-y-4 scale-95" enter-to-class="opacity-100 translate-y-0 scale-100" leave-active-class="transition ease-in duration-75" leave-from-class="opacity-100 translate-y-0 scale-100" leave-to-class="opacity-0 translate-y-4 scale-95">
                <div v-if="dropdownOpen" class="absolute right-0 mt-3 w-64 bg-white dark:bg-slate-800 rounded-3xl border border-slate-100 dark:border-slate-700 overflow-hidden py-2 z-[120]">
                  <div class="px-5 py-4 border-b border-slate-50 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900/50">
                    <div class="text-sm font-black text-slate-900 dark:text-white truncate">{{ userName }}</div>
                    <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mt-1">{{ userRole || 'Member' }}</div>
                  </div>
                  <div class="p-2 space-y-1">
                    <Link v-if="user && !isAdmin && !isVendor" :href="route('profile.edit')" class="flex items-center gap-3 px-3 py-2.5 text-xs font-black uppercase tracking-widest text-slate-600 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-600 rounded-xl transition-colors">
                      <i class="bi bi-gear" aria-hidden="true"></i> Account Settings
                    </Link>
                    <Link v-if="isAdmin" :href="route('admin.dashboard')" class="flex items-center gap-3 px-3 py-2.5 text-xs font-black uppercase tracking-widest text-slate-600 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-600 rounded-xl transition-colors">
                      <i class="bi" :class="icons.chart.bar" aria-hidden="true"></i> Admin Dashboard
                    </Link>
                    <Link v-if="isVendor" :href="route('vendor.dashboard')" class="flex items-center gap-3 px-3 py-2.5 text-xs font-black uppercase tracking-widest text-slate-600 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-600 rounded-xl transition-colors">
                      <i class="bi" :class="icons.ui.store" aria-hidden="true"></i> Vendor Dashboard
                    </Link>
                    <button @click="logout" class="flex items-center w-full gap-3 px-3 py-2.5 text-xs font-black uppercase tracking-widest text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10 rounded-xl transition-colors">
                      <i class="bi" :class="icons.ui.logout" aria-hidden="true"></i> Log out
                    </button>
                  </div>
                </div>
              </transition>
            </div>
          </div>
        </div>
      </div>
    </nav>

    <!-- Mobile Top Header (Sticky) -->
    <header class="mobile-app-header md:hidden sticky top-0 z-50 bg-white/95 dark:bg-slate-900/95 border-b border-slate-100 dark:border-slate-800 px-4 h-14 flex items-center justify-between">
      <div class="flex items-center gap-2">
        <BrandIcon :value="brand.brand.customer" label="NEMChow AI" class="h-7 w-7 text-lg" />
        <span class="text-base font-black tracking-tight text-slate-900 dark:text-white">NEMChow AI</span>
      </div>
      <div class="flex items-center gap-2">
        <CustomerNotificationBell v-if="isCustomer" :initial-count="unreadOrderNotifications" @count-updated="unreadOrderNotifications = $event" />
        <button @click="toggleDark" class="w-9 h-9 rounded-lg flex items-center justify-center text-base bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-yellow-400" aria-label="Toggle dark mode">
          <i class="bi" :class="isDark ? icons.ui.lightMode : icons.ui.darkMode" aria-hidden="true"></i>
        </button>
      </div>
    </header>

    <!-- Mobile Bottom Navigation -->
    <nav class="mobile-bottom-nav md:hidden fixed bottom-0 left-0 right-0 z-[100] min-h-[68px] px-1 pb-[env(safe-area-inset-bottom)] flex items-center justify-around bg-white/95 dark:bg-slate-950/95 border-t border-slate-200 dark:border-slate-800">

      <Link :href="route('stores.index')" class="flex-1 min-w-0 max-w-[80px] h-14 flex flex-col items-center justify-center gap-1 rounded-xl transition-all active:scale-95" :class="route().current('stores.*') ? 'text-nc-accent-text bg-nc-accent-soft' : 'text-slate-400 hover:text-nc-accent-text'">
        <BrandIcon :value="icons.auth.home" class="h-5 w-5 text-xl" />
        <span class="text-[9px] font-bold">Home</span>
      </Link>

      <Link :href="route('orders.index')" class="relative flex-1 min-w-0 max-w-[80px] h-14 flex flex-col items-center justify-center gap-1 rounded-xl transition-all active:scale-95" :class="route().current('orders.*') ? 'text-nc-accent-text bg-nc-accent-soft' : 'text-slate-400 hover:text-nc-accent-text'">
        <BrandIcon :value="icons.nav.inventory" class="h-5 w-5 text-xl" />
        <span v-if="unreadOrderNotifications > 0" class="absolute right-5 top-2 h-2.5 w-2.5 rounded-full bg-rose-500 ring-2 ring-white dark:ring-slate-950" aria-label="Unread order notifications"></span>
        <span class="text-[9px] font-bold">Orders</span>
      </Link>

      <Link :href="route('cart.page')" class="flex-1 min-w-0 max-w-[80px] h-14 flex flex-col items-center justify-center gap-1 rounded-xl transition-all active:scale-95" :class="route().current('cart.page') ? 'text-nc-accent-text bg-nc-accent-soft' : 'text-slate-400 hover:text-nc-accent-text hover:bg-nc-accent-soft'">
        <BrandIcon :value="icons.ui.cart" class="h-5 w-5 text-xl" />
        <span class="text-[9px] font-bold">Cart</span>
      </Link>

      <button @click="dropdownOpen = !dropdownOpen" class="flex-1 min-w-0 max-w-[80px] h-14 flex flex-col items-center justify-center gap-1 rounded-xl transition-all active:scale-95" :class="dropdownOpen ? 'text-nc-accent-text bg-nc-accent-soft' : 'text-slate-400 hover:text-nc-accent-text'">
        <BrandIcon :value="icons.nav.profile" class="h-5 w-5 text-xl" />
        <span class="text-[9px] font-bold">Profile</span>
      </button>

      <Link
        v-if="user && !isAdmin && !isVendor"
        :href="route('profile.edit')"
        class="flex-1 min-w-0 max-w-[80px] h-14 flex flex-col items-center justify-center gap-1 rounded-xl transition-all active:scale-95"
        :class="route().current('profile.*') ? 'text-nc-accent-text bg-nc-accent-soft' : 'text-slate-400 hover:text-nc-accent-text'"
      >
        <i class="bi bi-gear text-xl" aria-hidden="true"></i>
        <span class="text-[9px] font-bold">Settings</span>
      </Link>

    </nav>

    <!-- Logout Confirmation Modal -->
    <transition
      enter-active-class="transition duration-300 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-200 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div v-if="showLogoutConfirm" class="fixed inset-0 z-[200] bg-slate-950/40 flex items-center justify-center p-6" @click.self="showLogoutConfirm = false">
        <transition
          enter-active-class="transition duration-500 ease-out"
          enter-from-class="opacity-0 scale-90 translate-y-12"
          enter-to-class="opacity-100 scale-100 translate-y-0"
        >
          <div class="bg-white dark:bg-slate-900 rounded-xl p-12 w-full max-w-lg text-center border border-slate-200/60 dark:border-slate-800/60 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-2 bg-blue-600"></div>

            <div class="w-24 h-24 bg-blue-50 dark:bg-blue-900/20 rounded-[2.5rem] flex items-center justify-center text-4xl mx-auto mb-10 animate-bounce-slow">
              <i class="bi" :class="icons.auth.wave" aria-hidden="true"></i>
            </div>

            <h3 class="text-3xl font-black text-slate-900 dark:text-white tracking-tighter mb-4">Ready to Exit?</h3>
            <p class="text-slate-500 dark:text-slate-400 font-medium text-lg leading-relaxed mb-12 px-4">
              Are you sure you want to sign out from your <span class="font-black text-blue-600">NEMChow AI</span> account?
            </p>

            <div class="flex items-center gap-6">
              <button @click="showLogoutConfirm = false" class="flex-1 py-5 bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-xs font-black uppercase tracking-widest rounded-2xl hover:bg-slate-100 dark:hover:bg-slate-700 transition-all active:scale-95">
                Stay Here
              </button>
              <button @click="confirmLogout" class="flex-1 py-5 bg-blue-600 text-white text-xs font-black uppercase tracking-widest rounded-2xl hover:bg-blue-700 hover:-translate-y-1 transition-all active:scale-95">
                Yes, Sign Out
              </button>
            </div>
          </div>
        </transition>
      </div>
    </transition>

    <!-- Overlay to close dropdown / Mobile Profile -->
    <div v-if="dropdownOpen" class="fixed inset-0 z-[110] bg-slate-900/60 md:z-[40] md:bg-transparent" @click="dropdownOpen = false">
      <!-- Mobile Profile Sheet -->
      <div class="md:hidden absolute bottom-0 left-0 right-0 bg-white dark:bg-slate-900 rounded-t-xl p-8 animate-slide-up" @click.stop>
        <div class="w-12 h-1.5 bg-slate-200 dark:bg-slate-700 rounded-full mx-auto mb-8"></div>
        <div class="flex items-center gap-4 mb-8">
          <UserAvatar :src="user?.avatar" :name="userName" class="h-16 w-16 rounded-[1.5rem] bg-blue-600 text-2xl" />
          <div>
            <div class="text-xl font-black text-slate-900 dark:text-white tracking-tight">{{ userName }}</div>
            <div class="text-sm font-bold text-slate-400 uppercase tracking-widest">{{ userRole || 'Member' }}</div>
          </div>
        </div>
        <div class="space-y-4">
          <Link v-if="user && !isAdmin && !isVendor" :href="route('profile.edit')" class="flex items-center gap-4 p-5 bg-blue-50 dark:bg-blue-500/10 text-blue-600 rounded-3xl font-black uppercase text-xs tracking-[0.2em]">
            <i class="bi bi-gear" aria-hidden="true"></i> Account Settings
          </Link>
          <Link v-if="isAdmin" :href="route('admin.dashboard')" class="flex items-center gap-4 p-5 bg-blue-50 dark:bg-blue-500/10 text-blue-600 rounded-3xl font-black uppercase text-xs tracking-[0.2em]">
            <i class="bi" :class="icons.chart.bar" aria-hidden="true"></i> Admin Dashboard
          </Link>
          <Link v-if="isVendor" :href="route('vendor.dashboard')" class="flex items-center gap-4 p-5 bg-blue-50 dark:bg-blue-500/10 text-blue-600 rounded-3xl font-black uppercase text-xs tracking-[0.2em]">
            <i class="bi" :class="icons.ui.store" aria-hidden="true"></i> Vendor Dashboard
          </Link>
          <button @click="logout" class="w-full flex items-center gap-4 p-5 bg-rose-50 dark:bg-rose-500/10 text-rose-600 rounded-3xl font-black uppercase text-xs tracking-[0.2em] active:scale-95 transition-transform">
            <i class="bi" :class="icons.ui.logout" aria-hidden="true"></i> Logout Account
          </button>
        </div>
        <button @click="dropdownOpen = false" class="w-full mt-6 py-4 text-slate-400 font-black uppercase text-[10px] tracking-widest">Close Menu</button>
      </div>
    </div>

    <!-- Flash Messages (Mobile Optimized) -->
    <div class="fixed top-20 left-1/2 -translate-x-1/2 z-[120] w-full max-w-md px-6 space-y-3 pointer-events-none">
      <transition-group enter-active-class="transition ease-out duration-300" enter-from-class="opacity-0 -translate-y-8 scale-90" enter-to-class="opacity-100 translate-y-0 scale-100" leave-active-class="transition ease-in duration-200" leave-from-class="opacity-100 translate-y-0 scale-100" leave-to-class="opacity-0 -translate-y-8 scale-90">
        <div v-if="$page.props.flash?.success" key="success" class="pointer-events-auto flex items-center gap-3 px-6 py-4 bg-emerald-500 text-white rounded-[2rem] border border-[var(--color-border)]">
          <i class="bi text-xl" :class="icons.ui.success" aria-hidden="true"></i>
          <p class="text-sm font-black tracking-tight">{{ $page.props.flash.success }}</p>
        </div>
        <div v-if="$page.props.flash?.error" key="error" class="pointer-events-auto flex items-center gap-3 px-6 py-4 bg-rose-500 text-white rounded-[2rem] border border-[var(--color-border)]">
          <i class="bi text-xl" :class="icons.ui.error" aria-hidden="true"></i>
          <p class="text-sm font-black tracking-tight">{{ $page.props.flash.error }}</p>
        </div>
      </transition-group>
    </div>

    <!-- Main Content -->
    <main class="app-mobile-main container mx-auto px-3 sm:px-6 py-4 md:py-10">
      <slot />
    </main>

    <!-- NEMChow AI assistant -->
    <AiChatWidget v-if="user" />
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { Link, usePage, router } from '@inertiajs/vue3'
import AiChatWidget from '@/Components/AiChatWidget.vue'
import CustomerNotificationBell from '@/Components/CustomerNotificationBell.vue'
import BrandIcon from '@/Components/BrandIcon.vue'
import UserAvatar from '@/Components/UserAvatar.vue'
import { icons } from '@/config/icons'
import { brand } from '@/config/brand'

defineProps({ title: String })

const dropdownOpen = ref(false)
const showLogoutConfirm = ref(false)
const isDark = ref(false)
const page = usePage()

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

const user = computed(() => page.props.auth?.user || null)
const unreadOrderNotifications = ref(Number(page.props.unreadOrderNotifications || 0))
let unreadNotificationPoll = null
watch(() => page.props.unreadOrderNotifications, (count) => {
  unreadOrderNotifications.value = Number(count || 0)
})

onMounted(() => {
  // Initialize theme
  const savedTheme = localStorage.getItem('theme')
  if (savedTheme) {
    isDark.value = savedTheme === 'dark'
  } else {
    isDark.value = window.matchMedia('(prefers-color-scheme: dark)').matches
  }
  updateDarkMode()

  if (user.value && window.Echo) {
    window.Echo.private(`orders.${user.value.id}`)
      .listen('.order.updated', (e) => {
        router.reload({ only: ['unreadOrderNotifications'], preserveScroll: true })
        window.dispatchEvent(new CustomEvent('customer-order-notification-updated'))
        // Refresh the page data if we are on the orders page
        if (window.location.pathname.includes('/orders')) {
          router.reload({ only: ['orders'] })
        }

        // Show a custom toast/notification if needed
        console.log('Order updated:', e.order)
      })
  }
  if (user.value && !isAdmin.value && !isVendor.value) {
    unreadNotificationPoll = window.setInterval(() => {
      router.reload({ only: ['unreadOrderNotifications'], preserveScroll: true })
    }, 30000)
  }
})

onUnmounted(() => {
  if (unreadNotificationPoll) window.clearInterval(unreadNotificationPoll)
  if (user.value && window.Echo) {
    window.Echo.leave(`orders.${user.value.id}`)
  }
})

const userName = computed(() => user.value?.name || 'Guest User')
const userEmail = computed(() => user.value?.email || '')
const userRole = computed(() => user.value?.role ? user.value.role.toUpperCase() : '')
const isAdmin = computed(() => user.value?.role === 'admin')
const isVendor = computed(() => ['vendor', 'vendor_admin'].includes(user.value?.role))
const isCustomer = computed(() => ['user', 'student', 'faculty', 'customer'].includes(user.value?.role))

const logout = () => {
  showLogoutConfirm.value = true
  dropdownOpen.value = false
}

const confirmLogout = () => {
  router.post(route('logout'), {
    preserveScroll: true
  })
}
</script>

<style scoped>
@keyframes slide-up {
  from { transform: translateY(100%); }
  to { transform: translateY(0); }
}

@keyframes bounce-in {
  0% { transform: scale(0.9); opacity: 0; }
  50% { transform: scale(1.05); }
  100% { transform: scale(1); opacity: 1; }
}

@keyframes bounce-slow {
  0%, 100% {
    transform: translateY(-5%);
    animation-timing-function: cubic-bezier(0.8, 0, 1, 1);
  }
  50% {
    transform: translateY(0);
    animation-timing-function: cubic-bezier(0, 0, 0.2, 1);
  }
}

.animate-slide-up {
  animation: slide-up 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}

.animate-bounce-in {
  animation: bounce-in 0.5s cubic-bezier(0.16, 1, 0.3, 1);
}

.animate-bounce-slow {
  animation: bounce-slow 3s infinite;
}

/* Custom Hide Scrollbar */
.no-scrollbar::-webkit-scrollbar {
  display: none;
}
.no-scrollbar {
  -ms-overflow-style: none;
  scrollbar-width: none;
}
</style>
