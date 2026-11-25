<template>
  <AdminLayout title="System Dashboard">
    <div class="space-y-12 pb-20">
      <!-- Welcome Section -->
      <section class="relative overflow-hidden rounded-xl bg-[var(--color-primary)] p-8 sm:p-12 group">
        <div class="absolute inset-0 opacity-20 mix-blend-overlay pointer-events-none">
          <img src="https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=800&q=70" alt="" class="w-full h-full object-cover" />
        </div>
        <div class="relative z-10">
          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-8">
            <div class="space-y-6">
              <span class="inline-flex px-4 py-1.5 text-[10px] font-black uppercase tracking-[0.2em] text-white bg-white/10 border border-white/20 rounded-full">
                System Overview
              </span>
              <h2 class="text-4xl sm:text-6xl font-black text-white tracking-tighter leading-tight">
                Good Day, <span class="text-white">Admin.</span>
              </h2>
              <p class="text-lg font-medium text-white max-w-xl">
                NEMChow AI is performing well. You have <span class="text-white font-bold">{{ stats.pending_orders }} pending orders</span> that need your attention.
              </p>
            </div>
            <div class="flex flex-wrap gap-4">
              <div class="p-6 border-white/10 rounded-xl text-center min-w-[140px] flex-1 lg:flex-none">
                <div class="text-4xl font-black text-white mb-1">{{ stats.delivered_today }}</div>
                <div class="text-[10px] font-black text-white uppercase tracking-widest">Delivered Today</div>
              </div>
              <div class="p-6 border-white/10 rounded-xl text-center min-w-[140px] flex-1 lg:flex-none">
                <div :class="['text-4xl font-black mb-1',
                  stats.income_growth_percent > 0 ? 'text-emerald-300' :
                  stats.income_growth_percent < 0 ? 'text-rose-300' : 'text-white']">
                  {{ stats.income_growth_percent > 0 ? '+' : '' }}{{ stats.income_growth_percent }}%
                </div>
                <div class="text-[10px] font-black text-white uppercase tracking-widest">Growth MoM</div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Stats Grid -->
      <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
        <div v-for="stat in statCards" :key="stat.label"
          class="group p-8 bg-white dark:bg-slate-800 rounded-xl hover:-translate-y-2 border border-slate-100 dark:border-slate-700/50 transition-all duration-500">
          <div class="flex items-start justify-between mb-8">
            <div :class="['w-16 h-16 rounded-xl flex items-center justify-center text-3xl transition-transform duration-500 group-hover:rotate-12 group-hover:scale-110', stat.colorClass]">
              <i v-if="isBi(stat.icon)" class="bi text-3xl align-middle" :class="stat.icon" aria-hidden="true"></i>
              <template v-else>{{ stat.icon }}</template>
            </div>
            <span :class="['px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest bg-slate-50 dark:bg-slate-900 border border-slate-100 dark:border-slate-700', stat.textClass]">
              {{ stat.trend }}
            </span>
          </div>
          <div class="space-y-2">
            <div class="text-4xl font-black text-slate-900 dark:text-white tracking-tighter group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors">{{ stat.value }}</div>
            <div class="text-xs font-black text-slate-400 dark:text-slate-500 uppercase tracking-[0.2em]">{{ stat.label }}</div>
          </div>
        </div>
      </section>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-12">
        <!-- Revenue Chart -->
        <div class="lg:col-span-8 space-y-8">
          <div class="flex items-center justify-between px-6">
            <h3 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">Revenue Analytics</h3>
            <div class="flex p-1 bg-slate-100 dark:bg-slate-800 rounded-2xl">
              <button class="px-6 py-2 bg-white dark:bg-slate-700 text-slate-900 dark:text-white text-[10px] font-black uppercase tracking-widest rounded-xl">6 Months</button>
              <button class="px-6 py-2 text-slate-400 dark:text-slate-500 text-[10px] font-black uppercase tracking-widest rounded-xl hover:text-slate-600 dark:hover:text-slate-300 transition-all">Yearly</button>
            </div>
          </div>

          <div class="p-10 bg-white dark:bg-slate-800 rounded-xl border border-slate-100 dark:border-slate-700/50 min-h-[450px] flex flex-col group/chart">
            <div class="flex-1 flex items-end justify-between gap-6 pt-12 border-b border-slate-100 dark:border-slate-700 pb-6">
              <div v-for="pt in revenue_trend" :key="pt.label" class="flex-1 flex flex-col items-center gap-6 group">
                <div class="relative w-full flex flex-col items-center">
                  <!-- Bar with tooltip -->
                  <div
                    class="w-full max-w-[45px] rounded-t-xl bg-[var(--color-primary)] transition-all duration-1000 group-hover:scale-x-110 relative"
                    :style="{ height: barHeight(pt.amount) }"
                  >
                    <div class="absolute -top-12 left-1/2 -translate-x-1/2 bg-blue-600 dark:bg-blue-500 text-white text-[11px] font-black px-3 py-1.5 rounded-xl opacity-100 transition-all scale-100 whitespace-nowrap z-10">
                      ₱{{ formatAmount(pt.amount) }}
                    </div>
                  </div>
                </div>
                <span class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors">{{ pt.label }}</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Recent Activity / Global Alerts -->
        <div class="lg:col-span-4 space-y-8">
          <h3 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight px-6 pt-4">Low Stock Alerts</h3>
          <div class="space-y-4">
            <div v-if="low_stock_items.length === 0" class="p-8 text-center bg-white dark:bg-slate-800 rounded-xl border border-dashed border-slate-200 dark:border-slate-700">
              <i class="bi mb-2 block text-2xl text-emerald-600 dark:text-emerald-400" :class="icons.ui.success" aria-hidden="true"></i>
              <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Inventory Healthy</p>
            </div>
            <div v-for="item in low_stock_items" :key="item.id"
              class="p-6 bg-white dark:bg-slate-800 rounded-xl border border-slate-100 dark:border-slate-700/50 flex items-center gap-6 group hover:border-amber-500/30 dark:hover:border-amber-500/50 transition-all duration-500 hover:-translate-x-2">
              <div class="flex-1 min-w-0">
                <div class="text-base font-black text-slate-900 dark:text-white truncate tracking-tight mb-2">{{ item.name }}</div>
                <div class="flex items-center gap-3">
                  <div class="flex items-center gap-1.5 px-3 py-1 bg-amber-50 dark:bg-amber-500/10 rounded-lg">
                    <span class="text-[11px] font-black text-amber-700 dark:text-amber-400">Stock: {{ item.current_stock }} left</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, onMounted, onUnmounted } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { icons } from '@/config/icons'
import { useStorageUrl } from '@/Composables/useStorageUrl'

const { storageUrl } = useStorageUrl()

const props = defineProps({
  stats: Object,
  revenue_trend: Array,
  recent_orders: Array,
  low_stock_items: Array,
  stores: Array,
})

let pollingInterval = null

onMounted(() => {
  // Live Dashboard Polling (Every 10 seconds)
  pollingInterval = setInterval(() => {
    router.reload({
      only: ['stats', 'daily_store_stats', 'recent_orders', 'low_stock_items'],
      preserveScroll: true,
      preserveState: true
    })
  }, 10000)
})

onUnmounted(() => {
  if (pollingInterval) clearInterval(pollingInterval)
})

const statCards = computed(() => [
  {
    label: 'Daily Revenue',
    value: '₱' + formatRevenue(props.stats.daily_revenue),
    icon: icons.stats.revenue,
    trend: 'Today',
    colorClass: 'bg-emerald-50 text-emerald-600',
    textClass: 'text-emerald-500'
  },
  {
    label: 'Daily Waste',
    value: '₱' + formatRevenue(props.stats.daily_waste),
    icon: icons.stats.waste,
    trend: 'Today',
    colorClass: 'bg-rose-50 text-rose-600',
    textClass: 'text-rose-500'
  },
  {
    label: 'Total Revenue',
    value: '₱' + formatRevenue(props.stats.total_revenue),
    icon: icons.stats.totalRevenue,
    trend: 'High Yield',
    colorClass: 'bg-blue-50 text-blue-600',
    textClass: 'text-blue-500'
  },
  {
    label: 'Potential Waste',
    value: '₱' + formatRevenue(props.stats.live_potential_waste),
    icon: icons.stats.activeOrders,
    trend: 'Live Unsold',
    colorClass: 'bg-amber-50 text-amber-600',
    textClass: 'text-amber-500'
  },
  {
    label: 'Campus Stores',
    value: props.stats.total_stores,
    icon: icons.stats.campusStores,
    trend: 'Verified',
    colorClass: 'bg-blue-50 text-blue-600',
    textClass: 'text-blue-500'
  },
])

// Renders an icon prop as a Bootstrap icon when it looks like a bi-* class.
const isBi = (icon) => typeof icon === 'string' && icon.startsWith('bi-')

const formatRevenue = (val) => {
  if (!val) return '0'
  return new Intl.NumberFormat('en-PH').format(val)
}

const formatAmount = (val, short = false) => {
  if (short && val >= 1000) return (val / 1000).toFixed(1) + 'k'
  return new Intl.NumberFormat('en-PH').format(val)
}

const barHeight = (amount) => {
  const max = Math.max(...props.revenue_trend.map(r => r.amount), 1000)
  const percentage = (amount / max) * 100
  return `${Math.max(percentage, 5)}%`
}

function storeImageSrc(store) {
  const DEFAULT_STORE_IMAGE = 'https://images.unsplash.com/photo-1555392886-6f5ac0d4c58b?w=400&h=240&fit=crop&q=80'
  if (!store || !store.image) return DEFAULT_STORE_IMAGE
  if (String(store.image).startsWith('http') || String(store.image).startsWith('/images/')) return store.image
  return storageUrl(store.image)
}
</script>
