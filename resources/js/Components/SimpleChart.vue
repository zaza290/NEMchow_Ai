<template>
  <div class="w-full">
    <div class="flex items-end gap-2 sm:gap-3" :style="{ height: `${height}px` }">
      <div
        v-for="(point, index) in normalized"
        :key="`${point.label}-${index}`"
        class="group relative flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2"
      >
        <!-- Value on hover -->
        <div class="pointer-events-none absolute -top-1 z-10 whitespace-nowrap rounded-lg border border-slate-200/60 bg-white px-2 py-1 text-[10px] font-black text-slate-700 opacity-0 transition-opacity group-hover:opacity-100 dark:border-slate-800/60 dark:bg-slate-900 dark:text-slate-200">
          {{ prefix }}{{ format(point.amount) }}
        </div>

        <div
          class="w-full rounded-t-lg transition-all duration-500"
          :class="point.amount > 0 ? barClass : 'bg-slate-100 dark:bg-slate-800'"
          :style="{ height: `${point.percent}%`, minHeight: point.amount > 0 ? '6px' : '3px' }"
          :title="`${point.label}: ${prefix}${format(point.amount)}`"
        ></div>
      </div>
    </div>

    <div class="mt-3 flex items-start gap-2 sm:gap-3">
      <div
        v-for="(point, index) in normalized"
        :key="`label-${point.label}-${index}`"
        class="min-w-0 flex-1 truncate text-center text-[10px] font-black uppercase tracking-widest text-slate-400"
      >
        {{ point.label }}
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  // [{ label: 'Mon', amount: 1234.5 }]
  data: { type: Array, default: () => [] },
  height: { type: Number, default: 220 },
  prefix: { type: String, default: '₱' },
  tone: { type: String, default: 'accent' },
})

const BAR_CLASSES = {
  accent: 'bg-nc-accent',
  blue: 'bg-blue-600',
  emerald: 'bg-emerald-500',
}

const barClass = computed(() => BAR_CLASSES[props.tone] || BAR_CLASSES.accent)

const max = computed(() => Math.max(...props.data.map((d) => Number(d.amount) || 0), 1))

const normalized = computed(() =>
  props.data.map((d) => {
    const amount = Number(d.amount) || 0
    return {
      label: d.label,
      amount,
      percent: Math.max(0, Math.min(100, (amount / max.value) * 100)),
    }
  }),
)

const format = (value) =>
  Number(value).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
</script>
