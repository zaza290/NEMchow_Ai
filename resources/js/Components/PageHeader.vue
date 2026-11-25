<template>
  <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
      <div class="flex items-center gap-3">
        <span v-if="icon" class="text-2xl" aria-hidden="true">
          <i v-if="isBi" class="bi text-2xl align-middle" :class="icon"></i>
          <template v-else>{{ icon }}</template>
        </span>
        <h1 class="truncate text-2xl font-black tracking-tight text-slate-900 dark:text-white sm:text-3xl">
          {{ title }}
        </h1>
      </div>
      <p v-if="subtitle" class="mt-2 text-xs font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">
        {{ subtitle }}
      </p>
    </div>

    <div v-if="$slots.actions" class="flex flex-wrap items-center gap-3">
      <slot name="actions" />
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
  icon: { type: String, default: '' },
})

const isBi = computed(() => props.icon.startsWith('bi-'))
</script>
