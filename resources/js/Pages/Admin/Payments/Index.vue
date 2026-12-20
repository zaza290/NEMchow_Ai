<template>
  <AdminLayout title="Payments">
    <div class="payments-mgmt space-y-8">

      <!-- Error banner (shown instead of crashing when the API/DB fails) -->
      <section
        v-if="error"
        class="flex items-start gap-4 p-6 bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 rounded-xl"
        role="alert"
      >
        <span class="text-2xl leading-none"><i class="bi" :class="icons.ui.warning" aria-hidden="true"></i></span>
        <div>
          <p class="text-sm font-bold text-rose-800 dark:text-rose-300">Unable to load payments</p>
          <p class="text-xs text-rose-700 dark:text-rose-400 mt-1">{{ error }}</p>
        </div>
      </section>

      <!-- Stats -->
      <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div
          v-for="card in statCards"
          :key="card.label"
          class="p-6 bg-white dark:bg-slate-900 rounded-xl border border-slate-200/60 dark:border-slate-800/60"
        >
          <div class="flex items-center justify-between mb-4">
            <span class="w-11 h-11 rounded-xl bg-blue-50 dark:bg-blue-500/10 text-blue-600 dark:text-blue-300 flex items-center justify-center text-xl">
              <i class="bi" :class="card.icon" aria-hidden="true"></i>
            </span>
          </div>
          <div class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">{{ card.value }}</div>
          <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mt-1">{{ card.label }}</div>
        </div>
      </section>

      <!-- Filters -->
      <section class="bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200/60 dark:border-slate-800/60">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
          <input
            v-model="search"
            @keyup.enter="applyFilters"
            type="text"
            placeholder="Search order #, reference, account or customer..."
            class="flex-1 min-w-0 px-5 py-3.5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl text-sm text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-blue-600 outline-none"
          />

          <div class="flex flex-wrap items-center gap-3">
            <select
              v-model="status"
              @change="applyFilters"
              class="px-4 py-3.5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold uppercase tracking-widest text-slate-600 dark:text-slate-300 focus:ring-2 focus:ring-blue-600 outline-none cursor-pointer"
            >
              <option value="">All Statuses</option>
              <option v-for="(label, key) in statusOptions" :key="key" :value="key">{{ label }}</option>
            </select>

            <select
              v-model="method"
              @change="applyFilters"
              class="px-4 py-3.5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold uppercase tracking-widest text-slate-600 dark:text-slate-300 focus:ring-2 focus:ring-blue-600 outline-none cursor-pointer"
            >
              <option value="">All Methods</option>
              <option v-for="type in paymentTypes" :key="type.key" :value="type.key">{{ type.short }}</option>
            </select>

            <button
              @click="resetFilters"
              class="px-5 py-3.5 bg-blue-600 text-white text-xs font-bold uppercase tracking-widest rounded-xl hover:bg-blue-700 transition-colors"
            >
              Reset
            </button>
          </div>
        </div>
      </section>

      <!-- Table -->
      <section class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200/60 dark:border-slate-800/60 overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left">
            <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-800">
              <tr>
                <th class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-slate-500">Order</th>
                <th class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-slate-500">Customer</th>
                <th class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-slate-500">Method</th>
                <th class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-slate-500">Reference</th>
                <th class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-slate-500">Amount</th>
                <th class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-slate-500">Status</th>
                <th class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-slate-500">Date</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
              <tr v-for="payment in payments.data" :key="payment.id" class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 transition-colors">
                <td class="px-6 py-5">
                  <Link
                    v-if="payment.order"
                    :href="route('orders.receipt', payment.order.id)"
                    target="_blank"
                    class="text-sm font-bold text-blue-700 dark:text-blue-300 hover:underline"
                  >
                    {{ payment.order.order_number }}
                  </Link>
                  <span v-else class="text-sm text-slate-400">—</span>
                </td>
                <td class="px-6 py-5 text-sm text-slate-600 dark:text-slate-300">
                  {{ payment.order?.user?.full_name || payment.order?.user?.name || payment.order?.customer_name || (payment.order?.user_id ? 'Registered user' : '—') }}
                </td>
                <td class="px-6 py-5">
                  <span class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    {{ methodLabel(payment.method) }}
                  </span>
                </td>
                <td class="px-6 py-5 text-xs text-slate-500 dark:text-slate-400">
                  {{ payment.reference_number || payment.account_number || '—' }}
                </td>
                <td class="px-6 py-5 text-sm font-black text-slate-900 dark:text-white">
                  ₱{{ Number(payment.amount || 0).toFixed(2) }}
                </td>
                <td class="px-6 py-5">
                  <span :class="['px-3 py-1.5 rounded-lg text-[10px] font-black uppercase tracking-widest', statusClass(payment.status)]">
                    {{ statusLabel(payment.status) }}
                  </span>
                </td>
                <td class="px-6 py-5 text-xs text-slate-500 dark:text-slate-400">{{ formatDate(payment.created_at) }}</td>
              </tr>

              <tr v-if="payments.data.length === 0">
                <td colspan="7" class="px-6 py-24 text-center">
                  <div class="flex flex-col items-center gap-4">
                    <div class="w-20 h-20 bg-blue-50 dark:bg-blue-500/10 rounded-xl flex items-center justify-center text-3xl"><i class="bi" :class="icons.nav.payments" aria-hidden="true"></i></div>
                    <p class="text-sm font-bold text-slate-700 dark:text-slate-200">No payments found</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                      {{ hasActiveFilters ? 'Try adjusting your filters.' : 'Payments will appear here once customers start checking out.' }}
                    </p>
                    <button
                      v-if="hasActiveFilters"
                      @click="resetFilters"
                      class="mt-2 px-5 py-3 bg-blue-600 text-white text-[11px] font-bold uppercase tracking-widest rounded-xl hover:bg-blue-700 transition-colors"
                    >
                      Clear Filters
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Pagination -->
      <section v-if="payments.last_page > 1" class="flex justify-center gap-2 pb-4">
        <Link
          v-for="page in payments.last_page"
          :key="page"
          :href="pageUrl(page)"
          :class="['w-10 h-10 flex items-center justify-center rounded-xl text-xs font-bold transition-colors',
            page === payments.current_page
              ? 'bg-blue-600 text-white'
              : 'bg-white dark:bg-slate-900 text-slate-500 border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800']"
        >
          {{ page }}
        </Link>
      </section>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { icons } from '@/config/icons'

const props = defineProps({
  payments: { type: Object, default: () => ({ data: [], current_page: 1, last_page: 1, total: 0 }) },
  stats: { type: Object, default: () => ({}) },
  filters: { type: Object, default: () => ({}) },
  error: { type: String, default: null },
})

const page = usePage()
const paymentTypes = computed(() => page.props.paymentTypes || [])
const statusOptions = { pending: 'Pending', paid: 'Paid', failed: 'Failed' }

const search = ref(props.filters.search || '')
const status = ref(props.filters.status || '')
const method = ref(props.filters.method || '')

const hasActiveFilters = computed(() => Boolean(search.value || status.value || method.value))

const statCards = computed(() => [
  { icon: icons.nav.payments, label: 'Total Payments', value: props.stats.total ?? 0 },
  { icon: icons.ui.success, label: 'Paid', value: props.stats.paid ?? 0 },
  { icon: icons.order.pending, label: 'Pending', value: props.stats.pending ?? 0 },
  { icon: icons.nav.income, label: 'Collected', value: '₱' + Number(props.stats.collected || 0).toFixed(2) },
])

const methodLabel = (key) => paymentTypes.value.find(t => t.key === key)?.short || key || '—'
const statusLabel = (key) => statusOptions[key] || key

const statusClass = (key) => {
  if (key === 'paid') return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'
  if (key === 'failed') return 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300'
  return 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300'
}

const applyFilters = () => {
  router.get(route('admin.payments.index'), {
    search: search.value || undefined,
    status: status.value || undefined,
    method: method.value || undefined,
  }, { preserveState: true, preserveScroll: true, replace: true })
}

const resetFilters = () => {
  search.value = ''
  status.value = ''
  method.value = ''
  applyFilters()
}

const pageUrl = (pageNumber) => {
  const params = new URLSearchParams()
  if (search.value) params.set('search', search.value)
  if (status.value) params.set('status', status.value)
  if (method.value) params.set('method', method.value)
  params.set('page', pageNumber)
  return `${route('admin.payments.index')}?${params.toString()}`
}

const formatDate = (date) => {
  if (!date) return '—'
  return new Date(date).toLocaleDateString('en-PH', {
    month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit'
  })
}
</script>
