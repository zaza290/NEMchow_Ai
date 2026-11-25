<template>
  <component
    :is="href ? Link : 'div'"
    :href="href || undefined"
    class="group flex items-center gap-6 rounded-xl border border-slate-200/60 bg-white p-6 transition-colors duration-300 dark:border-slate-800/60 dark:bg-slate-900"
    :class="href ? 'hover:border-nc-accent-text' : ''"
  >
    <div
      class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl text-2xl transition-transform duration-300 group-hover:scale-105"
      :class="toneClass"
      aria-hidden="true"
    >
      <BrandIcon :value="icon" class="h-full w-full text-2xl" />
    </div>

    <div class="min-w-0">
      <div class="text-3xl font-black tracking-tighter text-slate-900 dark:text-white">
        {{ value }}<span v-if="suffix" class="ml-0.5 text-lg">{{ suffix }}</span>
      </div>
      <div class="mt-1 text-[10px] font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-500">
        {{ label }}
      </div>
      <div v-if="hint" class="mt-1 text-[11px] font-medium text-slate-400">{{ hint }}</div>
    </div>
  </component>
</template>

<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import BrandIcon from '@/Components/BrandIcon.vue'
import { icons } from '@/config/icons'

// Full class strings (not interpolated) so Tailwind's scanner picks them up.
const TONES = {
  slate: 'bg-slate-50 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
  blue: 'bg-blue-50 text-blue-600 dark:bg-blue-900/20 dark:text-blue-400',
  emerald: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-400',
  amber: 'bg-amber-50 text-amber-600 dark:bg-amber-900/20 dark:text-amber-400',
  rose: 'bg-rose-50 text-rose-600 dark:bg-rose-900/20 dark:text-rose-400',
  indigo: 'bg-indigo-50 text-indigo-600 dark:bg-indigo-900/20 dark:text-indigo-400',
}

const props = defineProps({
  label: { type: String, required: true },
  value: { type: [String, Number], default: 0 },
  icon: { type: String, default: icons.chart.bar },
  tone: { type: String, default: 'slate' },
  hint: { type: String, default: '' },
  suffix: { type: String, default: '' },
  href: { type: String, default: '' },
})

const toneClass = computed(() => TONES[props.tone] || TONES.slate)
</script>
