<template>
  <AdminLayout title="Income per Store">
    <div class="income-per-store space-y-10 pb-20">
      <!-- Page Header -->
      <section class="flex items-center justify-between">
        <div class="space-y-2">
          <h2 class="text-3xl font-black text-slate-900 dark:text-white tracking-tighter">Income per Store</h2>
          <p class="text-sm text-slate-500 dark:text-slate-400">Track performance across all campus stores</p>
        </div>
      </section>

      <!-- Summary KPI Cards -->
      <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="group p-6 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 transition-all duration-150">
          <div class="flex items-start justify-between mb-4">
            <div class="w-12 h-12 rounded-xl bg-blue-50 dark:bg-blue-900/20 flex items-center justify-center text-2xl text-blue-600 dark:text-blue-400">
              <i class="bi" :class="icons.chart.up" aria-hidden="true"></i>
            </div>
          </div>
          <div class="space-y-1">
            <div class="text-3xl font-black text-slate-900 dark:text-white tracking-tighter">₱{{ formatAmount(summary.total_income_all_stores) }}</div>
            <div class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest">Total Income</div>
          </div>
        </div>

        <div class="group p-6 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 transition-all duration-150">
          <div class="flex items-start justify-between mb-4">
            <div class="w-12 h-12 rounded-xl bg-blue-50 dark:bg-blue-900/20 flex items-center justify-center text-2xl text-blue-600 dark:text-blue-400">
              <i class="bi" :class="icons.nav.stores" aria-hidden="true"></i>
            </div>
          </div>
          <div class="space-y-1">
            <div class="text-3xl font-black text-slate-900 dark:text-white tracking-tighter">{{ summary.total_stores }}</div>
            <div class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest">Total Stores</div>
          </div>
        </div>

        <div class="group p-6 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 transition-all duration-150">
          <div class="flex items-start justify-between mb-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center text-2xl text-emerald-600 dark:text-emerald-400">
              <i class="bi" :class="icons.chart.medal" aria-hidden="true"></i>
            </div>
          </div>
          <div class="space-y-1">
            <div class="text-2xl font-black text-slate-900 dark:text-white tracking-tighter truncate">{{ summary.highest_earning_store?.store_name || '—' }}</div>
            <div class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest">Highest Earning</div>
          </div>
        </div>

        <div class="group p-6 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 transition-all duration-150">
          <div class="flex items-start justify-between mb-4">
            <div class="w-12 h-12 rounded-xl bg-blue-50 dark:bg-blue-900/20 flex items-center justify-center text-2xl text-blue-600 dark:text-blue-400">
              <i class="bi" :class="icons.chart.bar" aria-hidden="true"></i>
            </div>
          </div>
          <div class="space-y-1">
            <div class="text-3xl font-black text-slate-900 dark:text-white tracking-tighter">₱{{ formatAmount(summary.average_income_per_store) }}</div>
            <div class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest">Avg per Store</div>
          </div>
        </div>
      </section>

      <!-- Data Table -->
      <section class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
        <div class="p-6 border-b border-slate-100 dark:border-slate-800">
          <h3 class="text-lg font-semibold text-slate-900 dark:text-white">Store Performance</h3>
        </div>

        <div v-if="income_per_store.length === 0" class="p-12 text-center">
          <div class="text-6xl mb-4"><i class="bi" :class="icons.ui.empty" aria-hidden="true"></i></div>
          <p class="text-slate-500 dark:text-slate-400 font-medium">No income data available yet</p>
        </div>

        <table v-else class="w-full">
          <thead class="bg-slate-50 dark:bg-slate-800/50">
            <tr>
              <th class="text-left px-6 py-4 text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest">Rank</th>
              <th class="text-left px-6 py-4 text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest cursor-pointer hover:text-slate-700 dark:hover:text-slate-200" @click="toggleSort('store_name')">
                Store Name <i v-if="sortColumn === 'store_name'" class="bi align-middle" :class="sortDirection === 'asc' ? icons.ui.caretUp : icons.ui.caretDown" aria-hidden="true"></i>
              </th>
              <th class="text-left px-6 py-4 text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest">Total Orders</th>
              <th class="text-right px-6 py-4 text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest cursor-pointer hover:text-slate-700 dark:hover:text-slate-200" @click="toggleSort('total_income')">
                Total Income <i v-if="sortColumn === 'total_income'" class="bi align-middle" :class="sortDirection === 'asc' ? icons.ui.caretUp : icons.ui.caretDown" aria-hidden="true"></i>
              </th>
              <th class="text-right px-6 py-4 text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest">% of Total</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            <tr v-for="(store, index) in sortedIncomePerStore" :key="store.store_id" class="hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors">
              <td class="px-6 py-4">
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold text-xs">
                  {{ index + 1 }}
                </span>
              </td>
              <td class="px-6 py-4">
                <div class="font-semibold text-slate-900 dark:text-white">{{ store.store_name }}</div>
              </td>
              <td class="px-6 py-4">
                <span class="text-slate-700 dark:text-slate-300">{{ store.order_count }}</span>
              </td>
              <td class="px-6 py-4 text-right">
                <span class="font-bold text-slate-900 dark:text-white">₱{{ formatAmount(store.total_income) }}</span>
              </td>
              <td class="px-6 py-4 text-right">
                <span :class="['inline-flex items-center px-2 py-1 rounded-full text-xs font-bold', getPercentColor(getPercentOfTotal(store.total_income))]">
                  {{ getPercentOfTotal(store.total_income) }}%
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </section>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { icons } from '@/config/icons'

const props = defineProps({
  income_per_store: Array,
  summary: Object,
})

const sortColumn = ref('total_income')
const sortDirection = ref('desc')

const sortedIncomePerStore = computed(() => {
  return [...props.income_per_store].sort((a, b) => {
    let valA = sortColumn.value === 'store_name' ? a.store_name : a[sortColumn.value]
    let valB = sortColumn.value === 'store_name' ? b.store_name : b[sortColumn.value]
    if (sortColumn.value === 'store_name') {
      return sortDirection.value === 'asc' ? valA.localeCompare(valB) : valB.localeCompare(valA)
    } else {
      return sortDirection.value === 'asc' ? valA - valB : valB - valA
    }
  })
})

const toggleSort = (column) => {
  if (sortColumn.value === column) {
    sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc'
  } else {
    sortColumn.value = column
    sortDirection.value = column === 'total_income' ? 'desc' : 'asc'
  }
}

const formatAmount = (val) => {
  if (!val) return '0'
  return new Intl.NumberFormat('en-PH').format(parseFloat(val).toFixed(2))
}

const getPercentOfTotal = (storeIncome) => {
  const total = props.summary.total_income_all_stores
  if (total <= 0) return 0
  return parseFloat(((storeIncome / total) * 100).toFixed(1))
}

const getPercentColor = (percent) => {
  if (percent >= 50) return 'bg-brand-100 text-brand-600'
  if (percent >= 25) return 'bg-blue-50 text-blue-700'
  if (percent >= 10) return 'bg-emerald-50 text-emerald-700'
  return 'bg-slate-50 text-slate-700'
}
</script>
