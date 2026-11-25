<template>
  <div class="overflow-hidden rounded-xl border border-slate-200/60 bg-white dark:border-slate-800/60 dark:bg-slate-900">
    <div v-if="$slots.toolbar" class="border-b border-slate-100 p-4 dark:border-slate-800">
      <slot name="toolbar" />
    </div>

    <div class="hidden overflow-x-auto custom-scrollbar md:block">
      <table class="w-full border-separate border-spacing-0 text-left">
        <thead>
          <tr class="bg-slate-50/50 dark:bg-slate-950/30">
            <th
              v-for="col in columns"
              :key="col.key"
              class="whitespace-nowrap border-b border-slate-100 px-6 py-4 text-[10px] font-black uppercase tracking-[0.2em] text-slate-400 dark:border-slate-800 dark:text-slate-600"
              :class="alignClass(col.align)"
            >
              {{ col.label }}
            </th>
          </tr>
        </thead>

        <tbody class="divide-y divide-slate-50 dark:divide-slate-800/50">
          <tr
            v-for="row in rows"
            :key="row[rowKey]"
            class="transition-colors duration-200 hover:bg-slate-50/60 dark:hover:bg-slate-800/30"
          >
            <td
              v-for="col in columns"
              :key="col.key"
              class="px-6 py-5 align-middle text-sm text-slate-700 dark:text-slate-200"
              :class="alignClass(col.align)"
            >
              <!-- Named slot per column: `#cell-price="{ row }"` etc. -->
              <slot :name="`cell-${col.key}`" :row="row" :column="col">
                {{ row[col.key] }}
              </slot>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="divide-y divide-slate-100 md:hidden dark:divide-slate-800">
      <div
        v-for="row in rows"
        :key="row[rowKey]"
        class="space-y-3 p-4"
      >
        <div
          v-for="col in columns"
          :key="col.key"
          class="flex min-w-0 items-start justify-between gap-4"
        >
          <span class="shrink-0 text-[10px] font-black uppercase tracking-widest text-slate-400">{{ col.label }}</span>
          <div class="min-w-0 text-right text-sm font-bold text-slate-700 dark:text-slate-200">
            <slot :name="`cell-${col.key}`" :row="row" :column="col">
              {{ row[col.key] }}
            </slot>
          </div>
        </div>
      </div>
    </div>

    <!-- Loading skeleton -->
    <div v-if="loading" class="space-y-3 p-6">
      <div v-for="n in 4" :key="n" class="h-10 animate-pulse rounded-lg bg-slate-50 dark:bg-slate-800/50"></div>
    </div>

    <!-- Empty state (row that spans every column) -->
    <div v-else-if="rows.length === 0" class="p-6">
      <slot name="empty">
        <EmptyState title="No records found" message="There is nothing to display here yet." />
      </slot>
    </div>

    <div v-if="$slots.footer" class="border-t border-slate-100 p-4 dark:border-slate-800">
      <slot name="footer" />
    </div>
  </div>
</template>

<script setup>
import EmptyState from '@/Components/EmptyState.vue'

const props = defineProps({
  // [{ key: 'name', label: 'Item', align: 'left'|'right'|'center' }]
  columns: { type: Array, required: true },
  rows: { type: Array, default: () => [] },
  rowKey: { type: String, default: 'id' },
  loading: { type: Boolean, default: false },
})

const alignClass = (align) => {
  if (align === 'right') return 'text-right'
  if (align === 'center') return 'text-center'
  return 'text-left'
}
</script>
