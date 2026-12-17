<template>
  <AdminLayout title="Face Sign-in Management">
    <div class="space-y-8">
      <section class="space-y-2">
        <h1 class="text-2xl font-black text-slate-900 dark:text-white">Face Sign-in Management</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">
          Monitor accounts enrolled in face sign-in. Enrollment and removal remain under each user's control.
        </p>
      </section>

      <!-- Enrollment overview -->
      <section class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="p-6 bg-white dark:bg-slate-900 rounded-xl border border-slate-200/60 dark:border-slate-800/60 flex items-center gap-5">
          <div class="w-12 h-12 rounded-xl bg-blue-50 dark:bg-blue-900/20 flex items-center justify-center text-blue-600 dark:text-blue-400 text-xl">
            <i class="bi bi-people" aria-hidden="true"></i>
          </div>
          <div>
            <div class="text-3xl font-black text-slate-900 dark:text-white">{{ stats.total }}</div>
            <div class="text-[10px] font-black uppercase tracking-widest text-slate-400 mt-1">Enrolled Accounts</div>
          </div>
        </div>

        <div class="p-6 bg-white dark:bg-slate-900 rounded-xl border border-slate-200/60 dark:border-slate-800/60 flex items-center gap-5">
          <div class="w-12 h-12 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center text-emerald-600 dark:text-emerald-400 text-xl">
            <i class="bi bi-shield-check" aria-hidden="true"></i>
          </div>
          <div>
            <div class="text-3xl font-black text-slate-900 dark:text-white">{{ stats.active }}</div>
            <div class="text-[10px] font-black uppercase tracking-widest text-slate-400 mt-1">Active</div>
          </div>
        </div>

        <div class="p-6 bg-white dark:bg-slate-900 rounded-xl border border-slate-200/60 dark:border-slate-800/60 flex items-center gap-5">
          <div class="w-12 h-12 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-500 dark:text-slate-400 text-xl">
            <i class="bi bi-shield-slash" aria-hidden="true"></i>
          </div>
          <div>
            <div class="text-3xl font-black text-slate-900 dark:text-white">{{ stats.inactive }}</div>
            <div class="text-[10px] font-black uppercase tracking-widest text-slate-400 mt-1">Inactive</div>
          </div>
        </div>
      </section>

      <!-- Search and filters -->
      <section class="p-6 bg-white dark:bg-slate-900 rounded-xl border border-slate-200/60 dark:border-slate-800/60">
        <div class="flex flex-col lg:flex-row gap-4">
          <input
            v-model="search"
            type="search"
            placeholder="Search account name or email..."
            class="flex-1 min-w-0 px-5 py-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-blue-500"
          />

          <select
            v-model="roleFilter"
            class="px-5 py-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-700 dark:text-slate-200"
          >
            <option value="">All Roles</option>
            <option v-for="role in roles" :key="role" :value="role">{{ roleLabel(role) }}</option>
          </select>

          <select
            v-model="statusFilter"
            class="px-5 py-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-700 dark:text-slate-200"
          >
            <option value="">All Statuses</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>

          <button
            type="button"
            @click="clearFilters"
            class="px-5 py-4 rounded-xl border border-slate-200 dark:border-slate-700 text-sm font-bold text-slate-500 hover:text-blue-600 dark:hover:text-blue-400 transition-colors"
          >
            Clear Filters
          </button>
        </div>
      </section>

      <!-- Enrolled accounts -->
      <section class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200/60 dark:border-slate-800/60 overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="font-black text-slate-900 dark:text-white">Enrolled Accounts</h2>
            <p class="text-xs text-slate-400 mt-1">Showing {{ profiles.from ?? 0 }}–{{ profiles.to ?? 0 }} of {{ profiles.total }} accounts</p>
          </div>
          <span class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Read-only view</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left">
            <thead class="bg-slate-50 dark:bg-slate-950/40">
              <tr>
                <th class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-slate-400">Account</th>
                <th class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-slate-400">Role</th>
                <th class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-slate-400">Enrollment Date</th>
                <th class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-slate-400">Last Verified</th>
                <th class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-slate-400">Status</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
              <tr v-for="profile in profiles.data" :key="profile.user_id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                <td class="px-6 py-5">
                  <div class="font-bold text-sm text-slate-900 dark:text-white">{{ displayName(profile) }}</div>
                  <div class="text-xs text-slate-400 mt-1">{{ profile.email }}</div>
                </td>
                <td class="px-6 py-5">
                  <span class="inline-flex px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-[10px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    {{ roleLabel(profile.role) }}
                  </span>
                </td>
                <td class="px-6 py-5 text-sm text-slate-600 dark:text-slate-300">{{ formatDate(profile.enrolled_at) }}</td>
                <td class="px-6 py-5 text-sm text-slate-600 dark:text-slate-300">{{ formatDate(profile.last_verified_at) }}</td>
                <td class="px-6 py-5">
                  <span
                    :class="[
                      'inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-[10px] font-black uppercase tracking-wider',
                      profile.is_active
                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400'
                        : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'
                    ]"
                  >
                    <span :class="['w-1.5 h-1.5 rounded-full', profile.is_active ? 'bg-emerald-500' : 'bg-slate-400']"></span>
                    {{ profile.is_active ? 'Active' : 'Inactive' }}
                  </span>
                </td>
              </tr>

              <tr v-if="profiles.data.length === 0">
                <td colspan="5" class="px-6 py-20 text-center">
                  <div class="text-3xl text-slate-300 dark:text-slate-600 mb-3">
                    <i class="bi bi-person-bounding-box" aria-hidden="true"></i>
                  </div>
                  <p class="font-bold text-slate-700 dark:text-slate-200">No enrolled accounts found</p>
                  <p class="text-xs text-slate-400 mt-2">Try changing your search or filters.</p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="profiles.links.length > 3" class="px-6 py-5 border-t border-slate-100 dark:border-slate-800 flex flex-wrap justify-center gap-2">
          <Link
            v-for="(link, index) in profiles.links"
            :key="index"
            :href="link.url || '#'"
            :class="[
              'px-3 py-2 rounded-lg text-xs font-bold border transition-colors',
              link.active
                ? 'bg-blue-600 text-white border-blue-600'
                : link.url
                  ? 'text-slate-500 border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800'
                  : 'text-slate-300 dark:text-slate-600 border-transparent cursor-not-allowed'
            ]"
            :aria-disabled="!link.url"
            v-html="link.label"
          />
        </div>
      </section>

      <p class="text-xs text-slate-400 dark:text-slate-500">
        Privacy notice: This page displays account and enrollment metadata only. Face descriptors and other biometric data are not displayed or made available here.
      </p>
    </div>
  </AdminLayout>
</template>

<script setup>
import { onBeforeUnmount, ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'

const props = defineProps({
  profiles: { type: Object, required: true },
  stats: { type: Object, required: true },
  filters: { type: Object, required: true },
  roles: { type: Array, default: () => [] },
})

const search = ref(props.filters.search || '')
const roleFilter = ref(props.filters.role || '')
const statusFilter = ref(props.filters.status || '')
let filterTimer = null

watch([search, roleFilter, statusFilter], () => {
  if (filterTimer) clearTimeout(filterTimer)

  filterTimer = setTimeout(() => {
    router.get('/admin/face-sign-in', {
      search: search.value || undefined,
      role: roleFilter.value || undefined,
      status: statusFilter.value || undefined,
    }, {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    })
  }, 350)
})

onBeforeUnmount(() => {
  if (filterTimer) clearTimeout(filterTimer)
})

function clearFilters() {
  search.value = ''
  roleFilter.value = ''
  statusFilter.value = ''
}

function displayName(profile) {
  const fullName = [
    profile.first_name,
    profile.middle_name,
    profile.last_name,
  ].filter(Boolean).join(' ').trim()

  return fullName || profile.name || 'Unnamed Account'
}

function roleLabel(role) {
  const labels = {
    customer: 'Customer',
    student: 'Student',
    faculty: 'Faculty',
    vendor: 'Vendor',
    vendor_admin: 'Vendor Admin',
    admin: 'Admin',
  }

  return labels[role] || String(role || 'Unknown').replaceAll('_', ' ')
}

function formatDate(value) {
  if (!value) return 'Never'

  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return '—'

  return date.toLocaleString('en-PH', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}
</script>