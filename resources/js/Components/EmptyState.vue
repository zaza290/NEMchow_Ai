<template>
  <div class="flex flex-col items-center justify-center gap-6 rounded-xl border border-dashed border-slate-200 py-20 px-6 text-center dark:border-slate-800">
    <div class="flex h-24 w-24 items-center justify-center rounded-xl bg-slate-50 text-5xl dark:bg-slate-800/50" aria-hidden="true">
      <BrandIcon :value="icon" class="h-full w-full text-5xl" />
    </div>
    <div class="max-w-md space-y-2">
      <p class="text-lg font-black uppercase tracking-tight text-slate-900 dark:text-white">{{ title }}</p>
      <p v-if="message" class="text-xs font-medium text-slate-400">{{ message }}</p>
    </div>
    <slot name="action" />
  </div>
</template>

<script setup>
import BrandIcon from '@/Components/BrandIcon.vue'
import { icons } from '@/config/icons'

defineProps({
  title: { type: String, default: 'Nothing here yet' },
  message: { type: String, default: '' },
  icon: { type: String, default: icons.ui.empty },
})
</script>
