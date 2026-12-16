<template>
  <AdminLayout title="Orders Management">
    <div class="orders-mgmt space-y-10">

      <!-- Premium Filters & Search Bar -->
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
              placeholder="Search by order number, customer name, or store..."
              class="w-full pl-16 pr-8 py-5 bg-slate-50 dark:bg-slate-800/50 border-none rounded-xl text-sm font-bold text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-blue-600 transition-all placeholder:text-slate-400"
            />
          </div>

          <div class="flex flex-wrap items-center gap-4">
            <div class="flex items-center bg-slate-50 dark:bg-slate-800/50 p-1.5 rounded-xl border border-slate-100 dark:border-slate-800">
              <select v-model="statusFilter" class="bg-transparent border-none text-[11px] font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 focus:ring-0 cursor-pointer pr-10">
                <option value="">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="confirmed">Confirmed</option>
                <option value="preparing">Preparing</option>
                <option value="ready">Ready</option>
                <option value="delivered">Delivered</option>
                <option value="cancelled">Cancelled</option>
              </select>
            </div>

            <div class="flex items-center bg-slate-50 dark:bg-slate-800/50 p-1.5 rounded-xl border border-slate-100 dark:border-slate-800">
              <select v-model="paymentFilter" class="bg-transparent border-none text-[11px] font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 focus:ring-0 cursor-pointer pr-10">
                <option value="">All Payments</option>
                <option v-for="type in paymentTypes" :key="type.key" :value="type.key">{{ type.label }}</option>
              </select>
            </div>

            <button @click="resetFilters" class="p-4 bg-white dark:bg-slate-900 text-slate-400 hover:text-blue-600 rounded-xl border border-slate-100 dark:border-slate-800 transition-all active:scale-95">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
              </svg>
            </button>
          </div>
        </div>
      </section>

      <!-- Stats Row -->
      <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
        <div v-for="s in miniStats" :key="s.label"
          class="group p-8 bg-white dark:bg-slate-900 rounded-xl hover:-translate-y-1.5 transition-all duration-500 border border-slate-200/60 dark:border-slate-800/60 flex items-center gap-8">
          <div :class="['w-16 h-16 rounded-xl flex items-center justify-center text-3xl transition-all duration-500 group-hover:rotate-12 group-hover:scale-110', s.colorClass]">
            <i class="bi" :class="s.icon" aria-hidden="true"></i>
          </div>
          <div>
            <div class="text-4xl font-black text-slate-900 dark:text-white tracking-tighter">{{ s.value }}</div>
            <div class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-[0.2em] mt-1">{{ s.label }}</div>
          </div>
        </div>
      </section>

      <!-- Orders Data Table -->
      <section class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200/60 dark:border-slate-800/60 overflow-hidden relative">
        <div class="overflow-x-auto custom-scrollbar">
          <table class="w-full text-left border-separate border-spacing-0">
            <thead>
              <tr class="bg-slate-50/50 dark:bg-slate-950/30">
                <th class="px-10 py-6 text-[10px] font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-600 border-b border-slate-100 dark:border-slate-800">Identifier</th>
                <th class="px-10 py-6 text-[10px] font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-600 border-b border-slate-100 dark:border-slate-800">Client Info</th>
                <th class="px-10 py-6 text-[10px] font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-600 border-b border-slate-100 dark:border-slate-800">Origin</th>
                <th class="px-10 py-6 text-[10px] font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-600 border-b border-slate-100 dark:border-slate-800">Payload</th>
                <th class="px-10 py-6 text-[10px] font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-600 border-b border-slate-100 dark:border-slate-800">Valuation</th>
                <th class="px-10 py-6 text-[10px] font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-600 border-b border-slate-100 dark:border-slate-800">Status</th>
                <th class="px-10 py-6 text-center text-[10px] font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-600 border-b border-slate-100 dark:border-slate-800">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-50 dark:divide-slate-800/50">
              <tr v-for="order in filteredOrders" :key="order.id" class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-all duration-300 group">
                <td class="px-10 py-8">
                  <div class="flex flex-col gap-1.5">
                    <span class="font-mono text-[11px] font-black text-slate-900 dark:text-blue-400">{{ order.order_number }}</span>
                    <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">{{ formatDate(order.created_at) }}</span>
                  </div>
                </td>
                <td class="px-10 py-8">
                  <div class="flex items-center gap-4">
                    <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-sm font-black text-slate-400">
                      {{ (order.user?.name || order.customer_name || 'G').charAt(0) }}
                    </div>
                    <div class="flex flex-col">
                      <span class="text-sm font-black text-slate-900 dark:text-white group-hover:text-blue-600 transition-colors">{{ order.user?.name || order.customer_name || 'Walk-in Customer' }}</span>
                      <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest mt-0.5">{{ order.user?.role || (order.customer_name ? 'Walk-in Customer' : 'Guest') }}</span>
                    </div>
                  </div>
                </td>
                <td class="px-10 py-8">
                  <span class="text-[11px] font-black text-slate-600 dark:text-slate-400 uppercase tracking-widest">{{ order.store?.name || 'NEMChow AI Central' }}</span>
                </td>
                <td class="px-10 py-8">
                  <div class="flex flex-wrap gap-2">
                    <div v-for="item in (order.order_items || []).slice(0, 2)" :key="item.id" class="flex items-center gap-2 px-3 py-1.5 bg-slate-50 dark:bg-slate-800/50 text-slate-600 dark:text-slate-300 text-[10px] font-black rounded-lg border border-slate-100 dark:border-slate-700">
                      <span class="text-blue-600 dark:text-blue-400">{{ item.quantity }}x</span>
                      <span class="truncate max-w-[100px]">{{ item.menu_item?.name }}</span>
                    </div>
                    <div v-if="(order.order_items || []).length > 2" class="px-3 py-1.5 bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 text-[9px] font-black uppercase tracking-widest rounded-lg">
                      +{{ order.order_items.length - 2 }} more
                    </div>
                  </div>
                </td>
                <td class="px-10 py-8">
                  <div class="flex flex-col gap-1">
                    <span class="text-lg font-black text-slate-900 dark:text-white tracking-tighter">&#8369;{{ parseFloat(order.total_amount).toFixed(2) }}</span>
                    <span :class="['text-[9px] font-black uppercase tracking-widest', order.payment_status === 'paid' ? 'text-emerald-500' : 'text-amber-500']">
                      {{ order.payment_status === 'paid' ? 'Verified Paid' : 'Payment Pending' }}
                    </span>
                  </div>
                </td>
                <td class="px-10 py-8">
                  <div class="relative min-w-[140px]">
                    <select
                      :value="order.status"
                      @change="updateStatus(order.id, $event.target.value)"
                      class="w-full pl-4 pr-10 py-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all focus:ring-4 focus:ring-blue-500/10 outline-none appearance-none cursor-pointer"
                      :class="{
                        'text-amber-600 dark:text-amber-400 bg-amber-50/30': order.status === 'pending',
                        'text-blue-600 dark:text-blue-400 bg-blue-50/30': order.status === 'confirmed',
                        'text-blue-600 dark:text-blue-400 bg-blue-50/30': order.status === 'preparing',
                        'text-blue-600 dark:text-blue-400 bg-blue-50/30': order.status === 'ready',
                        'text-emerald-600 dark:text-emerald-400 bg-emerald-50/30': order.status === 'delivered',
                        'text-rose-600 dark:text-rose-400 bg-rose-50/30': order.status === 'cancelled'
                      }"
                    >
                      <option value="pending">Pending</option>
                      <option value="confirmed">Confirmed</option>
                      <option value="preparing">Preparing</option>
                      <option value="ready">Ready</option>
                      <option value="delivered">Delivered</option>
                      <option value="cancelled">Cancelled</option>
                    </select>
                    <div class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none opacity-40">
                      <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                      </svg>
                    </div>
                  </div>
                </td>
                <td class="px-10 py-8">
                  <div class="flex items-center justify-center gap-3">
                    <button
                      v-if="order.payment?.status !== 'paid' && order.payment_method !== 'cod' && order.payment_status !== 'paid'"
                      @click="verifyPayment(order.id)"
                      class="px-6 py-3 bg-blue-600 text-white hover:bg-blue-700 text-[9px] font-black uppercase tracking-widest rounded-xl hover:-translate-y-0.5 transition-all active:scale-95"
                    >
                      Verify Payment
                    </button>
                    <Link :href="route('orders.receipt', order.id)" target="_blank" class="w-10 h-10 bg-slate-50 dark:bg-slate-800 text-slate-400 hover:text-blue-600 dark:hover:text-blue-400 rounded-xl flex items-center justify-center transition-all border border-slate-100 dark:border-slate-700">
                      <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                      </svg>
                    </Link>
                  </div>
                </td>
              </tr>
              <tr v-if="filteredOrders.length === 0">
                <td colspan="7" class="px-10 py-32 text-center">
                  <div class="flex flex-col items-center gap-8">
                    <div class="w-32 h-32 bg-slate-50 dark:bg-slate-800/50 rounded-xl flex items-center justify-center text-6xl animate-pulse">
                      <i class="bi" :class="icons.order.delivered" aria-hidden="true"></i>
                    </div>
                    <div class="space-y-2">
                      <p class="text-xl font-black text-slate-900 dark:text-white uppercase tracking-tight">Zero Results Found</p>
                      <p class="text-[10px] font-bold text-slate-400 uppercase tracking-[0.2em]">Adjust your filters or try a different search term</p>
                    </div>
                    <button @click="resetFilters" class="px-8 py-4 bg-blue-600 text-white hover:bg-blue-700 text-[10px] font-black uppercase tracking-widest rounded-xl hover:-translate-y-1 transition-all active:scale-95">Clear All Filters</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Pagination Modern Styling -->
      <section v-if="orders.last_page > 1" class="flex justify-center pt-10">
        <div class="bg-white dark:bg-slate-900 p-2 rounded-xl border border-slate-200/60 dark:border-slate-800/60 flex items-center gap-1.5">
          <Link
            v-for="page in orders.last_page"
            :key="page"
            :href="orders.path + '?page=' + page"
            :class="['w-12 h-12 flex items-center justify-center rounded-xl text-xs font-black transition-all duration-300 active:scale-90',
              page === orders.current_page
                ? 'bg-blue-600 text-white hover:bg-blue-700'
                : 'text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white']"
          >
            {{ page }}
          </Link>
        </div>
      </section>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { icons } from '@/config/icons'

const props = defineProps({ orders: Object })

const page = usePage()
const paymentTypes = computed(() => page.props.paymentTypes || [])

const search = ref('')
const statusFilter = ref('')
const paymentFilter = ref('')

let pollingInterval = null

onMounted(() => {
  // Real-time Orders Polling (Every 5 seconds)
  pollingInterval = setInterval(() => {
    router.reload({
      only: ['orders'],
      preserveScroll: true,
      preserveState: true
    })
  }, 5000)
})

onUnmounted(() => {
  if (pollingInterval) clearInterval(pollingInterval)
})

const resetFilters = () => {
  search.value = ''
  statusFilter.value = ''
  paymentFilter.value = ''
}

const filteredOrders = computed(() => {
  let data = props.orders.data || []
  if (search.value) {
    const q = search.value.toLowerCase()
    data = data.filter(o =>
      o.order_number?.toLowerCase().includes(q) ||
      o.user?.name?.toLowerCase().includes(q) ||
      o.customer_name?.toLowerCase().includes(q) ||
      o.store?.name?.toLowerCase().includes(q)
    )
  }
  if (statusFilter.value) data = data.filter(o => o.status === statusFilter.value)
  if (paymentFilter.value) data = data.filter(o => o.payment_method === paymentFilter.value)
  return data
})

const miniStats = computed(() => {
  const data = props.orders.data || []
  return [
    { icon: icons.order.pending, label: 'Pending Orders', value: data.filter(o => o.status === 'pending').length, colorClass: 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400' },
    { icon: icons.order.preparing, label: 'In Preparation', value: data.filter(o => o.status === 'preparing').length, colorClass: 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400' },
    { icon: icons.order.ready, label: 'Ready for Pickup', value: data.filter(o => o.status === 'ready').length, colorClass: 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400' },
    { icon: icons.order.delivered, label: 'Total Delivered', value: data.filter(o => o.status === 'delivered').length, colorClass: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400' },
  ]
})

const updateStatus = (orderId, status) => {
  router.patch(route('admin.orders.status', { order: orderId }), { status }, {
    preserveScroll: true,
    preserveState: true
  })
}

const verifyPayment = (orderId) => {
  router.patch(route('admin.orders.verify-payment', { order: orderId }), {}, {
    preserveScroll: true,
    preserveState: true
  })
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('en-PH', {
    month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit'
  })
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
</style>
