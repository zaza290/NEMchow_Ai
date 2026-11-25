<template>
  <VendorLayout title="Dashboard" :store="store">
    <div class="space-y-8">
      <PageHeader
        :icon="icons.nav.dashboard"
        :title="`Good day, ${store.name || 'Vendor'}!`"
        subtitle="Your store at a glance"
      >
        <template #actions>
          <Link
            :href="route('vendor.pos.index')"
            class="rounded-xl bg-nc-accent px-5 py-3 text-[10px] font-black uppercase tracking-widest text-white transition-opacity hover:opacity-90 active:scale-95"
          >
            + New walk-in sale
          </Link>
          <Link
            :href="route('vendor.orders.index')"
            class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-[10px] font-black uppercase tracking-widest text-slate-500 transition-colors hover:border-nc-accent-text hover:text-nc-accent-text dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400"
          >
            View orders
          </Link>
        </template>
      </PageHeader>

      <!-- Stat cards -->
      <section class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Today's Sales" :value="peso(stats.todays_sales)" :icon="icons.stats.sales" tone="emerald" hint="Paid orders only" />
        <StatCard label="Total Orders" :value="stats.total_orders" :icon="icons.stats.totalOrders" tone="blue" />
        <StatCard
          label="Active Orders"
          :value="stats.pending_orders"
          :icon="icons.stats.activeOrders"
          tone="amber"
          hint="Pending, preparing or ready"
        />
        <StatCard
          label="Low / Out of Stock"
          :value="stats.low_stock_count + stats.out_of_stock_count"
          :icon="icons.stats.lowStock"
          tone="rose"
          :hint="`${stats.out_of_stock_count} out of stock`"
        />
      </section>

      <!-- Sales trend -->
      <section class="rounded-xl border border-slate-200/60 bg-white p-6 dark:border-slate-800/60 dark:bg-slate-900">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="text-base font-black tracking-tight text-slate-900 dark:text-white">Last 7 days</h2>
            <p class="mt-1 text-[10px] font-black uppercase tracking-widest text-slate-400">Paid sales trend</p>
          </div>
          <div class="rounded-xl bg-nc-accent-soft px-4 py-2 text-[10px] font-black uppercase tracking-widest text-nc-accent-text">
            {{ peso(stats.todays_sales) }} today
          </div>
        </div>
        <SimpleChart :data="sales_trend" :height="220" />
      </section>

      <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
        <!-- Recent orders -->
        <section class="xl:col-span-3">
          <div class="mb-4 flex items-center justify-between">
            <h2 class="text-base font-black tracking-tight text-slate-900 dark:text-white">Recent orders</h2>
            <Link :href="route('vendor.orders.index')" class="text-[10px] font-black uppercase tracking-widest text-nc-accent-text hover:underline">
              See all
            </Link>
          </div>

          <DataTable :columns="orderColumns" :rows="recent_orders">
            <template #cell-order_number="{ row }">
              <span class="font-black text-slate-900 dark:text-white">#{{ row.order_number }}</span>
              <div class="mt-0.5 text-[10px] font-medium text-slate-400">{{ row.customer_name || row.user?.name || 'Customer' }}</div>
            </template>
            <template #cell-items="{ row }">
              <span class="text-slate-500">{{ (row.order_items || []).length }} item(s)</span>
            </template>
            <template #cell-total_amount="{ row }">
              <span class="font-black text-slate-900 dark:text-white">{{ peso(row.total_amount) }}</span>
            </template>
            <template #cell-status="{ row }">
              <span class="rounded-full px-3 py-1 text-[10px] font-black uppercase tracking-widest" :class="statusClass(row.status)">
                {{ row.status }}
              </span>
            </template>
            <template #empty>
              <EmptyState :icon="icons.nav.orders" title="No orders yet" message="Walk-in sales and customer orders will show up here." />
            </template>
          </DataTable>
        </section>

        <!-- Low stock -->
        <section class="xl:col-span-2">
          <div class="mb-4 flex items-center justify-between">
            <h2 class="text-base font-black tracking-tight text-slate-900 dark:text-white">Stock alerts</h2>
            <Link :href="route('vendor.inventory.index')" class="text-[10px] font-black uppercase tracking-widest text-nc-accent-text hover:underline">
              Manage
            </Link>
          </div>

          <div class="rounded-xl border border-slate-200/60 bg-white p-6 dark:border-slate-800/60 dark:bg-slate-900">
            <ul v-if="low_stock_items.length" class="space-y-4">
              <li
                v-for="item in low_stock_items"
                :key="item.id"
                class="flex items-center justify-between gap-4 border-b border-slate-100 pb-4 last:border-0 last:pb-0 dark:border-slate-800"
              >
                <span class="min-w-0 truncate text-sm font-bold text-slate-700 dark:text-slate-200">{{ item.name }}</span>
                <span
                  class="shrink-0 rounded-full px-3 py-1 text-[10px] font-black uppercase tracking-widest"
                  :class="item.current_stock <= 0
                    ? 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400'
                    : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400'"
                >
                  {{ item.current_stock }} left
                </span>
              </li>
            </ul>

            <EmptyState
              v-else
              :icon="icons.ui.success"
              title="All good"
              message="No item is running low on stock right now."
            />
          </div>
        </section>
      </div>
    </div>
  </VendorLayout>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import VendorLayout from '@/Layouts/VendorLayout.vue'
import PageHeader from '@/Components/PageHeader.vue'
import StatCard from '@/Components/StatCard.vue'
import DataTable from '@/Components/DataTable.vue'
import EmptyState from '@/Components/EmptyState.vue'
import SimpleChart from '@/Components/SimpleChart.vue'
import { icons } from '@/config/icons'

defineProps({
  store: { type: Object, default: () => ({}) },
  stats: { type: Object, default: () => ({}) },
  low_stock_items: { type: Array, default: () => [] },
  recent_orders: { type: Array, default: () => [] },
  sales_trend: { type: Array, default: () => [] },
})

const orderColumns = [
  { key: 'order_number', label: 'Order' },
  { key: 'items', label: 'Items' },
  { key: 'total_amount', label: 'Total', align: 'right' },
  { key: 'status', label: 'Status', align: 'right' },
]

const STATUS_CLASSES = {
  pending: 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400',
  confirmed: 'bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400',
  preparing: 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-400',
  ready: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400',
  delivered: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
  completed: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
  cancelled: 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400',
}

const statusClass = (status) => STATUS_CLASSES[status] || STATUS_CLASSES.delivered

const peso = (value) =>
  '₱' + Number(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
</script>
