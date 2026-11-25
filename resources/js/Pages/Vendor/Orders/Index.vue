<template>
  <VendorLayout title="Orders" :store="store">
    <div class="space-y-8">
      <PageHeader :icon="icons.nav.orders" title="Incoming orders" subtitle="Update each order as it moves through your kitchen">
        <template #actions>
          <button
            type="button"
            class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-[10px] font-black uppercase tracking-widest text-slate-500 transition-colors hover:border-nc-accent-text hover:text-nc-accent-text dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400"
            @click="reload"
          >
            <i class="bi" :class="icons.ui.refresh" aria-hidden="true"></i> Refresh
          </button>
        </template>
      </PageHeader>

      <section class="grid grid-cols-2 gap-6 lg:grid-cols-4">
        <StatCard label="New / Confirmed" :value="counts.pending" :icon="icons.stats.newOrders" tone="amber" />
        <StatCard label="Preparing" :value="counts.preparing" :icon="icons.stats.preparing" tone="indigo" />
        <StatCard label="Ready" :value="counts.ready" :icon="icons.stats.ready" tone="emerald" />
        <StatCard label="Completed" :value="counts.completed" :icon="icons.stats.completed" tone="slate" />
      </section>

      <!-- Status filter -->
      <div class="flex flex-wrap gap-2">
        <button
          v-for="tab in tabs"
          :key="tab.value"
          type="button"
          class="rounded-xl px-4 py-2.5 text-[10px] font-black uppercase tracking-widest transition-colors"
          :class="filters.status === tab.value
            ? 'bg-nc-accent text-white'
            : 'bg-white text-slate-500 hover:text-nc-accent-text dark:bg-slate-900 dark:text-slate-400'"
          @click="filterBy(tab.value)"
        >
          {{ tab.label }}
        </button>
      </div>

      <DataTable :columns="columns" :rows="orders.data">
        <template #cell-order_number="{ row }">
          <span class="font-black text-slate-900 dark:text-white">#{{ row.order_number }}</span>
          <div class="mt-0.5 text-[10px] font-medium text-slate-400">{{ formatDate(row.created_at) }}</div>
        </template>

        <template #cell-customer="{ row }">
          <div class="text-xs font-bold text-slate-700 dark:text-slate-200">
            {{ row.customer_name || row.user?.name || 'Customer' }}
          </div>
          <div class="mt-0.5 text-[10px] uppercase tracking-widest text-slate-400">{{ row.order_type || 'online' }}</div>
        </template>

        <template #cell-items="{ row }">
          <ul class="space-y-1">
            <li
              v-for="(line, index) in row.order_items"
              :key="index"
              class="text-[11px] font-medium text-slate-500 dark:text-slate-400"
            >
              {{ line.quantity }}× {{ line.menu_item?.name || 'Item' }}
            </li>
          </ul>
        </template>

        <template #cell-total="{ row }">
          <div class="text-sm font-black text-slate-900 dark:text-white">{{ peso(row.total_amount) }}</div>
          <div class="mt-0.5 text-[10px] uppercase tracking-widest" :class="row.payment_status === 'paid' ? 'text-emerald-600' : 'text-amber-600'">
            {{ row.payment_method }} · {{ row.payment_status }}
          </div>
        </template>

        <template #cell-status="{ row }">
          <span class="rounded-full px-3 py-1 text-[10px] font-black uppercase tracking-widest" :class="statusClass(row.status)">
            {{ row.status }}
          </span>
        </template>

        <template #cell-actions="{ row }">
          <div class="flex items-center justify-end gap-2">
            <Link
              v-if="row.receipt_number && row.payment_status === 'paid'"
              :href="route('vendor.pos.receipt', row.id)"
              class="rounded-lg border border-slate-200 px-3 py-2 text-[10px] font-black uppercase tracking-widest text-slate-500 transition-colors hover:border-nc-accent-text hover:text-nc-accent-text dark:border-slate-800 dark:text-slate-400"
            >
              <i class="bi" :class="icons.ui.print" aria-hidden="true"></i> Receipt
            </Link>

            <button
              v-if="nextStatus(row.status) && (!isUnpaidWallet(row))"
              type="button"
              class="rounded-lg bg-nc-accent px-3 py-2 text-[10px] font-black uppercase tracking-widest text-white active:scale-95"
              :disabled="updatingId === row.id"
              @click="updateStatus(row, nextStatus(row.status))"
            >
              Mark {{ nextStatus(row.status) }}
            </button>

            <button
              v-if="!['delivered', 'cancelled'].includes(row.status) && !isUnpaidWallet(row)"
              type="button"
              class="rounded-lg bg-rose-50 px-3 py-2 text-[10px] font-black uppercase tracking-widest text-rose-600 active:scale-95 dark:bg-rose-500/10 dark:text-rose-400"
              @click="updateStatus(row, 'cancelled')"
            >
              Cancel
            </button>
            <span
              v-if="isUnpaidWallet(row)"
              class="text-[10px] font-black uppercase tracking-widest text-amber-600 dark:text-amber-400"
            >
              Awaiting payment
            </span>
          </div>
        </template>

        <template #empty>
          <EmptyState
            :icon="icons.nav.orders"
            title="No orders yet"
            message="New customer and walk-in orders will appear here in real time."
          />
        </template>

        <template #footer>
          <div v-if="orders.links?.length > 3" class="flex flex-wrap items-center gap-2">
            <template v-for="(link, index) in orders.links" :key="index">
              <Link
                v-if="link.url"
                :href="link.url"
                class="rounded-lg px-3 py-2 text-xs font-black"
                :class="link.active ? 'bg-nc-accent text-white' : 'text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800'"
                v-html="link.label"
              />
              <span v-else class="px-3 py-2 text-xs font-black text-slate-300" v-html="link.label" />
            </template>
          </div>
        </template>
      </DataTable>
    </div>
  </VendorLayout>
</template>

<script setup>
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import VendorLayout from '@/Layouts/VendorLayout.vue'
import PageHeader from '@/Components/PageHeader.vue'
import StatCard from '@/Components/StatCard.vue'
import DataTable from '@/Components/DataTable.vue'
import EmptyState from '@/Components/EmptyState.vue'
import { icons } from '@/config/icons'

const props = defineProps({
  store: { type: Object, default: () => ({}) },
  orders: { type: Object, default: () => ({ data: [], links: [] }) },
  filters: { type: Object, default: () => ({ status: '' }) },
  counts: { type: Object, default: () => ({ pending: 0, preparing: 0, ready: 0, completed: 0 }) },
})

const columns = [
  { key: 'order_number', label: 'Order' },
  { key: 'customer', label: 'Customer' },
  { key: 'items', label: 'Items' },
  { key: 'total', label: 'Total', align: 'right' },
  { key: 'status', label: 'Status', align: 'center' },
  { key: 'actions', label: 'Actions', align: 'right' },
]

const tabs = [
  { label: 'All', value: '' },
  { label: 'Pending', value: 'pending' },
  { label: 'Preparing', value: 'preparing' },
  { label: 'Ready', value: 'ready' },
  { label: 'Delivered', value: 'delivered' },
  { label: 'Cancelled', value: 'cancelled' },
]

const STATUS_CLASSES = {
  pending: 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400',
  confirmed: 'bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400',
  preparing: 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-400',
  ready: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400',
  delivered: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
  cancelled: 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400',
}

// Kitchen flow: pending -> confirmed -> preparing -> ready -> delivered.
const FLOW = { pending: 'confirmed', confirmed: 'preparing', preparing: 'ready', ready: 'delivered' }

const statusClass = (status) => STATUS_CLASSES[status] || STATUS_CLASSES.delivered
const nextStatus = (status) => FLOW[status] || null
const isUnpaidWallet = (order) =>
  ['gcash', 'paymaya'].includes(order.payment_method) && order.payment_status !== 'paid'

const updatingId = ref(null)

const updateStatus = (order, status) => {
  updatingId.value = order.id
  router.patch(route('vendor.orders.status', order.id), { status }, {
    preserveScroll: true,
    onFinish: () => { updatingId.value = null },
  })
}

const filterBy = (status) => {
  router.get(route('vendor.orders.index'), status ? { status } : {}, { preserveState: true, preserveScroll: true })
}

const reload = () => router.reload({ only: ['orders', 'counts'] })

const formatDate = (value) =>
  new Date(value).toLocaleString('en-PH', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })

const peso = (value) =>
  '₱' + Number(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
</script>
