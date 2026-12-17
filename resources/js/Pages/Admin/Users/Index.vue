<template>
  <AdminLayout title="Users Management">
    <div class="users-mgmt space-y-10">

      <!-- Stats Overview -->
      <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
        <div class="group p-8 bg-white dark:bg-slate-900 rounded-xl hover:-translate-y-1.5 transition-all duration-500 border border-slate-200/60 dark:border-slate-800/60 flex items-center gap-8">
          <div class="w-16 h-16 rounded-xl bg-blue-50 dark:bg-blue-900/20 flex items-center justify-center text-3xl transition-all duration-500 group-hover:rotate-12 group-hover:scale-110 text-blue-600 dark:text-blue-400">
            <i class="bi" :class="icons.nav.users" aria-hidden="true"></i>
          </div>
          <div>
            <div class="text-4xl font-black text-slate-900 dark:text-white tracking-tighter">{{ counts?.total ?? users.total }}</div>
            <div class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-[0.2em] mt-1">Total Registry</div>
          </div>
        </div>

        <div class="group p-8 bg-white dark:bg-slate-900 rounded-xl hover:-translate-y-1.5 transition-all duration-500 border border-slate-200/60 dark:border-slate-800/60 flex items-center gap-8">
          <div class="w-16 h-16 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center text-3xl transition-all duration-500 group-hover:rotate-12 group-hover:scale-110 text-emerald-600 dark:text-emerald-400">
            <i class="bi" :class="icons.auth.person" aria-hidden="true"></i>
          </div>
          <div>
            <div class="text-4xl font-black text-slate-900 dark:text-white tracking-tighter">{{ customerCount }}</div>
            <div class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-[0.2em] mt-1">Customers</div>
          </div>
        </div>

        <div class="group p-8 bg-white dark:bg-slate-900 rounded-xl hover:-translate-y-1.5 transition-all duration-500 border border-slate-200/60 dark:border-slate-800/60 flex items-center gap-8">
          <div class="w-16 h-16 rounded-xl bg-blue-50 dark:bg-blue-900/20 flex items-center justify-center text-3xl transition-all duration-500 group-hover:rotate-12 group-hover:scale-110 text-blue-600 dark:text-blue-400">
            <i class="bi" :class="icons.nav.stores" aria-hidden="true"></i>
          </div>
          <div>
            <div class="text-4xl font-black text-slate-900 dark:text-white tracking-tighter">{{ vendorCount }}</div>
            <div class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-[0.2em] mt-1">Vendors</div>
          </div>
        </div>

        <div class="group p-8 bg-white dark:bg-slate-900 rounded-xl hover:-translate-y-1.5 transition-all duration-500 border border-slate-200/60 dark:border-slate-800/60 flex items-center gap-8">
          <div class="w-16 h-16 rounded-xl bg-slate-50 dark:bg-slate-800 flex items-center justify-center text-3xl transition-all duration-500 group-hover:rotate-12 group-hover:scale-110 text-slate-600 dark:text-slate-300">
            <i class="bi" :class="icons.auth.shield" aria-hidden="true"></i>
          </div>
          <div>
            <div class="text-4xl font-black text-slate-900 dark:text-white tracking-tighter">{{ adminCount }}</div>
            <div class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-[0.2em] mt-1">Admins</div>
          </div>
        </div>
      </section>

      <!-- Search & Filters -->
      <section class="bg-white dark:bg-slate-900 p-8 rounded-xl border border-slate-200/60 dark:border-slate-800/60">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-8">
          <div class="flex-1 max-w-2xl relative group">
            <div class="absolute inset-y-0 left-6 flex items-center pointer-events-none text-slate-400 group-focus-within:text-blue-600 transition-colors">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
            </div>
            <input
              v-model="search"
              type="text"
              placeholder="Search by full name, email, or ID..."
              class="w-full pl-16 pr-8 py-5 bg-slate-50 dark:bg-slate-800/50 border-none rounded-xl text-sm font-bold text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-nc-focus transition-all placeholder:text-slate-400"
            />
          </div>

          <div class="flex flex-wrap items-center gap-4">
            <div class="flex items-center bg-slate-50 dark:bg-slate-800/50 p-1.5 rounded-xl border border-slate-100 dark:border-slate-800">
              <select v-model="roleFilter" class="bg-transparent border-none text-[11px] font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 focus:ring-0 cursor-pointer pr-10">
                <option value="">All Roles</option>
                <option value="customer">Customer</option>
                <option value="vendor">Vendor</option>
                <option value="admin">Admin</option>
              </select>
            </div>

            <div class="flex items-center bg-slate-50 dark:bg-slate-800/50 p-1.5 rounded-xl border border-slate-100 dark:border-slate-800">
              <select v-model="statusFilter" class="bg-transparent border-none text-[11px] font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 focus:ring-0 cursor-pointer pr-10">
                <option value="">All Status</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </select>
            </div>

            <button @click="clearFilters" class="p-4 bg-white dark:bg-slate-900 text-slate-400 hover:text-blue-600 rounded-xl border border-slate-100 dark:border-slate-800 transition-all active:scale-95">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
              </svg>
            </button>
          </div>
        </div>
      </section>

      <!-- Users Table -->
      <section class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200/60 dark:border-slate-800/60 overflow-hidden relative">
        <div class="overflow-x-auto custom-scrollbar">
          <table class="w-full text-left border-separate border-spacing-0">
            <thead>
              <tr class="bg-slate-50/50 dark:bg-slate-950/30">
                <th class="px-10 py-6 text-[10px] font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-600 border-b border-slate-100 dark:border-slate-800">Account User</th>
                <th class="px-10 py-6 text-[10px] font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-600 border-b border-slate-100 dark:border-slate-800">Role & Rank</th>
                <th class="px-10 py-6 text-[10px] font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-600 border-b border-slate-100 dark:border-slate-800">Engagement</th>
                <th class="px-10 py-6 text-[10px] font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-600 border-b border-slate-100 dark:border-slate-800">Status</th>
                <th class="px-10 py-6 text-center text-[10px] font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-600 border-b border-slate-100 dark:border-slate-800">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-50 dark:divide-slate-800/50">
              <tr v-for="user in filteredUsers" :key="user.id" class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-all duration-300 group">
                <td class="px-10 py-8">
                  <div class="flex items-center gap-6">
                    <div class="relative group/avatar">
                      <div class="w-14 h-14 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-lg font-black text-slate-500 dark:text-slate-400 group-hover/avatar:scale-105 transition-transform duration-500">
                        {{ displayName(user).charAt(0).toUpperCase() || 'U' }}
                      </div>
                      <div :class="['absolute -bottom-1 -right-1 w-4 h-4 rounded-full border-2 border-white dark:border-slate-900', user.status === 'active' ? 'bg-emerald-500' : 'bg-slate-300']"></div>
                    </div>
                    <div class="flex flex-col">
                      <span class="text-base font-black text-slate-900 dark:text-white group-hover:text-blue-600 transition-colors">{{ displayName(user) }}</span>
                      <span class="text-[11px] font-medium text-slate-400 tracking-tight mt-0.5">{{ user.email }}</span>
                    </div>
                  </div>
                </td>
                <td class="px-10 py-8">
                  <span :class="['px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest border',
                    'bg-slate-50 text-slate-600 border-slate-100 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700']">
                    <i class="bi me-1 align-middle" :class="roleMeta(user.role).icon" aria-hidden="true"></i>{{ roleMeta(user.role).label }}
                  </span>
                  <div v-if="user.store" class="mt-2 text-[10px] font-medium text-slate-400">
                    <i class="bi me-1 align-middle" :class="icons.nav.stores" aria-hidden="true"></i>{{ user.store.name }}
                  </div>
                </td>
                <td class="px-10 py-8">
                  <div class="flex items-center gap-4">
                    <div class="p-3 bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-slate-100 dark:border-slate-700">
                      <div class="text-lg font-black text-slate-900 dark:text-white leading-none">{{ user.orders_count || 0 }}</div>
                      <div class="text-[8px] font-black text-slate-400 uppercase tracking-widest mt-1">Orders</div>
                    </div>
                    <div class="text-[10px] font-medium text-slate-400">
                      Joined <br/> {{ formatDate(user.created_at) }}
                    </div>
                  </div>
                </td>
                <td class="px-10 py-8">
                  <button
                    @click="toggleStatus(user)"
                    :class="['group flex items-center gap-2 px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all active:scale-95',
                      user.status === 'active' ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400 hover:bg-emerald-100' : 'bg-slate-100 text-slate-400 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700']"
                  >
                    <span :class="['w-1.5 h-1.5 rounded-full', user.status === 'active' ? 'bg-emerald-500' : 'bg-slate-400']"></span>
                    {{ user.status }}
                  </button>
                </td>
                <td class="px-10 py-8">
                  <div class="flex items-center justify-center gap-3">
                    <button @click="confirmDelete(user)" class="w-11 h-11 bg-rose-50 dark:bg-rose-500/10 text-rose-500 hover:bg-rose-500 hover:text-white transition-all rounded-xl flex items-center justify-center border border-rose-100 dark:border-rose-500/20 active:scale-90">
                      <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                      </svg>
                    </button>
                  </div>
                </td>
              </tr>
              <tr v-if="filteredUsers.length === 0">
                <td colspan="6" class="px-10 py-32 text-center">
                  <div class="flex flex-col items-center gap-8">
                    <div class="w-32 h-32 bg-slate-50 dark:bg-slate-800/50 rounded-xl flex items-center justify-center text-6xl animate-pulse">
                      <i class="bi" :class="icons.auth.detective" aria-hidden="true"></i>
                    </div>
                    <div class="space-y-2">
                      <p class="text-xl font-black text-slate-900 dark:text-white uppercase tracking-tight">No Users Found</p>
                      <p class="text-[10px] font-bold text-slate-400 uppercase tracking-[0.2em]">Adjust your filters or try a different search</p>
                    </div>
                    <button @click="clearFilters" class="px-8 py-4 bg-blue-600 text-white hover:bg-blue-700 text-[10px] font-black uppercase tracking-widest rounded-xl hover:-translate-y-1 transition-all active:scale-95">Clear All Filters</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Pagination Modern Styling -->
      <section v-if="users.last_page > 1" class="flex justify-center pt-10">
        <div class="bg-white dark:bg-slate-900 p-2 rounded-xl border border-slate-200/60 dark:border-slate-800/60 flex items-center gap-1.5">
          <Link
            v-for="page in users.last_page"
            :key="page"
            :href="pageUrl(page)"
            :class="['w-12 h-12 flex items-center justify-center rounded-xl text-xs font-black transition-all duration-300 active:scale-90',
              page === users.current_page
                ? 'bg-blue-600 text-white hover:bg-blue-700'
                : 'text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white']"
          >
            {{ page }}
          </Link>
        </div>
      </section>
    </div>

    <!-- Premium Delete Confirmation Modal -->
    <transition
      enter-active-class="transition duration-300 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-200 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div v-if="deleteTarget" class="fixed inset-0 bg-slate-950/40 z-[100] flex items-center justify-center p-6" @click.self="deleteTarget = null">
        <transition
          enter-active-class="transition duration-500 ease-out"
          enter-from-class="opacity-0 scale-90 translate-y-12"
          enter-to-class="opacity-100 scale-100 translate-y-0"
        >
          <div class="bg-white dark:bg-slate-900 rounded-xl p-12 w-full max-w-lg text-center border border-slate-200/60 dark:border-slate-800/60 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-2 bg-rose-500"></div>

            <div class="w-24 h-24 bg-rose-50 dark:bg-rose-500/10 rounded-xl flex items-center justify-center text-4xl mx-auto mb-10 animate-bounce-slow">
              <i class="bi" :class="icons.ui.warning" aria-hidden="true"></i>
            </div>

            <h3 class="text-3xl font-black text-slate-900 dark:text-white tracking-tighter mb-4">Confirm Deletion</h3>
            <p class="text-slate-500 dark:text-slate-400 font-medium text-lg leading-relaxed mb-12 px-4">
              You are about to permanently remove <span class="font-black text-slate-900 dark:text-white underline decoration-rose-500 decoration-4 underline-offset-4">{{ displayName(deleteTarget) }}</span> from the NEMChow AI registry. This action is irreversible.
            </p>

            <div class="flex items-center gap-6">
              <button @click="deleteTarget = null" class="flex-1 py-5 bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-xs font-black uppercase tracking-widest rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700 transition-all active:scale-95">
                Cancel
              </button>
              <button @click="deleteUser" class="flex-1 py-5 bg-rose-500 text-white text-xs font-black uppercase tracking-widest rounded-xl hover:bg-rose-600 hover:-translate-y-1 transition-all active:scale-95">
                Yes, Remove
              </button>
            </div>
          </div>
        </transition>
      </div>
    </transition>
  </AdminLayout>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { icons } from '@/config/icons'

const props = defineProps({ users: Object, counts: Object, filters: Object })

const search = ref(props.filters?.search || '')
const roleFilter = ref(props.filters?.role || '')
const statusFilter = ref(props.filters?.status || '')
const deleteTarget = ref(null)

const allUsers = computed(() => props.users.data || [])

const displayName = (user) => {
  if (!user) return 'Unnamed User'
  const full = [user.first_name, user.last_name].filter((part) => String(part || '').trim()).join(' ').trim()
  return full || String(user.full_name || user.name || '').trim() || 'Unnamed User'
}

const filteredUsers = computed(() => allUsers.value)

let filterTimeout = null

watch([search, roleFilter, statusFilter], () => {
  if (filterTimeout) clearTimeout(filterTimeout)

  filterTimeout = setTimeout(() => {
    router.get('/admin/users', {
      search: search.value,
      role: roleFilter.value,
      status: statusFilter.value,
    }, {
      preserveState: true,
      preserveScroll: true,
      replace: true,
      only: ['users', 'filters', 'counts'],
    })
  }, 350)
})

const clearFilters = () => {
  search.value = ''
  roleFilter.value = ''
  statusFilter.value = ''
}

const pageUrl = (page) => {
  const params = new URLSearchParams()
  if (props.filters?.search) params.set('search', props.filters.search)
  if (props.filters?.role) params.set('role', props.filters.role)
  if (props.filters?.status) params.set('status', props.filters.status)
  params.set('page', String(page))

  return `${props.users.path}?${params.toString()}`
}

const customerCount = computed(() => Number(props.counts?.customers ?? 0))
const vendorCount = computed(() => Number(props.counts?.vendors ?? 0))
const adminCount = computed(() => Number(props.counts?.admins ?? 0))

const ROLE_META = {
  user: { icon: icons.auth.person, label: 'Customer' },
  student: { icon: icons.auth.person, label: 'Customer' },
  faculty: { icon: icons.auth.person, label: 'Customer' },
  customer: { icon: icons.auth.person, label: 'Customer' },
  vendor: { icon: icons.nav.stores, label: 'Vendor' },
  vendor_admin: { icon: icons.nav.stores, label: 'Vendor' },
  admin: { icon: icons.auth.shield, label: 'Admin' },
}
const roleMeta = (role) => ROLE_META[role] || { icon: 'bi-question-circle', label: role || 'Unknown' }

const toggleStatus = (user) => {
  const nextStatus = user.status === 'active' ? 'inactive' : 'active'
  router.patch(`/admin/users/${user.id}`, {
    status: nextStatus
  }, {
    preserveScroll: true,
    onSuccess: () => { user.status = nextStatus }
  })
}

const confirmDelete = (user) => { deleteTarget.value = user }

const deleteUser = () => {
  router.delete(`/admin/users/${deleteTarget.value.id}`, {
    onSuccess: () => { deleteTarget.value = null }
  })
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('en-PH', { month: 'short', year: 'numeric' })
}
</script>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  height: 4px;
  width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  @apply bg-slate-200 dark:bg-slate-700 rounded-full;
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

.animate-bounce-slow {
  animation: bounce-slow 3s infinite;
}
</style>
