<template>
  <VendorLayout title="Sales Reports" :store="store">
    <div class="space-y-8">
      <PageHeader :icon="icons.nav.reports" title="Sales reports" subtitle="Daily, weekly and monthly performance">
        <template #actions>
          <a
            :href="route('vendor.reports.export', { filter: currentFilter })"
            class="rounded-xl bg-nc-accent px-5 py-3 text-[10px] font-black uppercase tracking-widest text-white transition-opacity hover:opacity-90 active:scale-95"
          >
            <i class="bi" :class="icons.ui.download" aria-hidden="true"></i> Export CSV
          </a>
        </template>
      </PageHeader>

      <!-- Range filter -->
      <div class="flex flex-wrap gap-2">
        <button
          v-for="option in ranges"
          :key="option.value"
          type="button"
          class="rounded-xl px-4 py-2.5 text-[10px] font-black uppercase tracking-widest transition-colors"
          :class="currentFilter === option.value
            ? 'bg-nc-accent text-white'
            : 'bg-white text-slate-500 hover:text-nc-accent-text dark:bg-slate-900 dark:text-slate-400'"
          @click="setFilter(option.value)"
        >
          {{ option.label }}
        </button>
      </div>

      <section class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Total Sales" :value="peso(stats.total_sales)" :icon="icons.stats.sales" tone="emerald" :hint="rangeHint" />
        <StatCard label="Paid Orders" :value="stats.order_count" :icon="icons.stats.paidOrders" tone="blue" />
        <StatCard label="Average Order" :value="peso(stats.average_order)" :icon="icons.chart.up" tone="indigo" />
        <StatCard label="Active Orders" :value="stats.pending_orders" :icon="icons.stats.activeOrders" tone="amber" />
      </section>

      <section class="rounded-xl border border-slate-200/60 bg-white p-6 dark:border-slate-800/60 dark:bg-slate-900">
        <div class="mb-6">
          <h2 class="text-base font-black tracking-tight text-slate-900 dark:text-white">
            {{ currentFilter === 'monthly' ? 'Last 6 months' : 'Selected range' }}
          </h2>
          <p class="mt-1 text-[10px] font-black uppercase tracking-widest text-slate-400">Paid sales</p>
        </div>
        <SimpleChart :data="trend" :height="260" />
      </section>

      <section>
        <h2 class="mb-4 text-base font-black tracking-tight text-slate-900 dark:text-white">Top selling items</h2>
        <DataTable :columns="itemColumns" :rows="stats.top_items">
          <template #cell-name="{ row }">
            <span class="font-black text-slate-900 dark:text-white">{{ row.menu_item?.name || 'Item' }}</span>
          </template>
          <template #cell-total_quantity="{ row }">
            <span class="font-bold text-slate-700 dark:text-slate-200">{{ row.total_quantity }}</span>
          </template>
          <template #cell-total_revenue="{ row }">
            <span class="font-black text-slate-900 dark:text-white">{{ peso(row.total_revenue) }}</span>
          </template>
          <template #empty>
            <EmptyState :icon="icons.chart.bar" title="No sales in this range" message="Try a wider date range or complete a sale at the POS." />
          </template>
        </DataTable>
      </section>
    </div>
  </VendorLayout>
</template>

<script setup>
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import VendorLayout from '@/Layouts/VendorLayout.vue'
import PageHeader from '@/Components/PageHeader.vue'
import StatCard from '@/Components/StatCard.vue'
import DataTable from '@/Components/DataTable.vue'
import EmptyState from '@/Components/EmptyState.vue'
import SimpleChart from '@/Components/SimpleChart.vue'
import { icons } from '@/config/icons'

const props = defineProps({
  store: { type: Object, default: () => ({}) },
  currentFilter: { type: String, default: 'daily' },
  stats: { type: Object, default: () => ({}) },
  trend: { type: Array, default: () => [] },
})

const ranges = [
  { label: 'Today', value: 'daily' },
  { label: 'This week', value: 'weekly' },
  { label: 'This month', value: 'monthly' },
]

const itemColumns = [
  { key: 'name', label: 'Item' },
  { key: 'total_quantity', label: 'Units sold', align: 'center' },
  { key: 'total_revenue', label: 'Revenue', align: 'right' },
]

const rangeHint = computed(() => ({
  daily: 'Since midnight today',
  weekly: 'Since the start of this week',
  monthly: 'Since the start of this month',
}[props.currentFilter] || ''))

const setFilter = (filter) => {
  router.get(route('vendor.reports.index'), { filter }, { preserveState: true, preserveScroll: true })
}

const peso = (value) =>
  '₱' + Number(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
</script>
