<template>
  <header class="sticky top-0 z-40 border-b border-slate-200/60 bg-nc-base px-4 py-4 dark:border-slate-800/60 dark:bg-slate-950 sm:px-8">
    <div class="flex items-center justify-between gap-4">
      <div class="flex min-w-0 items-center gap-3">
        <!-- Mobile hamburger (hidden on desktop) -->
        <button
          type="button"
          class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-slate-200/60 bg-white text-lg text-slate-600 active:scale-90 dark:border-slate-800/60 dark:bg-slate-900 dark:text-slate-300 lg:hidden"
          aria-label="Open menu"
          @click="$emit('open-menu')"
        >
          <BrandIcon :value="icons.ui.menu" class="h-full w-full text-lg" />
        </button>

        <slot name="left" />

        <div class="min-w-0">
          <h1 class="truncate text-xl font-black tracking-tight text-slate-900 dark:text-white sm:text-2xl">
            {{ title }}
          </h1>
          <p v-if="subtitle" class="truncate text-[10px] font-black uppercase tracking-[0.2em] text-slate-400">
            {{ subtitle }}
          </p>
        </div>
      </div>

      <div class="flex items-center gap-3">
        <slot name="actions" />
      </div>
    </div>
  </header>
</template>

<script setup>
import BrandIcon from '@/Components/BrandIcon.vue'
import { icons } from '@/config/icons'

defineProps({
  title: { type: String, default: '' },
  subtitle: { type: String, default: '' },
})

defineEmits(['open-menu'])
</script>
