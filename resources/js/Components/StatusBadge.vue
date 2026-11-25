<template>
  <span
    class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[10px] font-black uppercase tracking-widest"
    :class="tone"
  >
    <i v-if="meta.icon" class="bi text-xs align-middle" :class="meta.icon" aria-hidden="true"></i>
    <span>{{ label }}</span>
  </span>
</template>

<script setup>
import { computed } from 'vue'

// Single source of truth for status pills across Vendor + Admin.
// `kind` chooses the vocabulary ('payment' | 'order'), `status` is the raw value.
const props = defineProps({
  status: { type: String, default: '' },
  kind: { type: String, default: 'payment' }, // payment | order
  label: { type: String, default: '' },
})

const PAYMENT = {
  paid:     { label: 'Paid',     tone: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400', icon: 'bi-check-circle' },
  unpaid:   { label: 'Unpaid',   tone: 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400',       icon: 'bi-clock' },
  pending:  { label: 'Pending',  tone: 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400',       icon: 'bi-hourglass-split' },
  failed:   { label: 'Failed',   tone: 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400',           icon: 'bi-x-circle' },
  refunded: { label: 'Refunded', tone: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',          icon: 'bi-arrow-counterclockwise' },
}

const ORDER = {
  pending:   { label: 'Pending',   tone: 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400',       icon: 'bi-hourglass-split' },
  confirmed: { label: 'Confirmed', tone: 'bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400',           icon: 'bi-check-circle' },
  preparing: { label: 'Preparing', tone: 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-400',    icon: 'bi-fire' },
  ready:     { label: 'Ready',     tone: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400', icon: 'bi-bag-check' },
  delivered: { label: 'Delivered', tone: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',          icon: 'bi-box-seam' },
  completed: { label: 'Completed', tone: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400', icon: 'bi-flag' },
  cancelled: { label: 'Cancelled', tone: 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400',           icon: 'bi-x-circle' },
}

const table = computed(() => (props.kind === 'order' ? ORDER : PAYMENT))
const meta = computed(() => {
  const key = String(props.status || '').toLowerCase()
  return table.value[key] || {
    label: props.status || '—',
    tone: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
    icon: 'bi-dot',
  }
})

const tone = computed(() => meta.value.tone)
</script>
