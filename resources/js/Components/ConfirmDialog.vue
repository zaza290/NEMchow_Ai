<template>
  <transition
    enter-active-class="transition duration-200 ease-out"
    enter-from-class="opacity-0"
    enter-to-class="opacity-100"
    leave-active-class="transition duration-150 ease-in"
    leave-from-class="opacity-100"
    leave-to-class="opacity-0"
  >
    <div
      v-if="modelValue"
      class="fixed inset-0 z-[150] flex items-center justify-center bg-slate-950/40 p-6"
      @click.self="cancel"
    >
      <div
        role="dialog"
        aria-modal="true"
        class="w-full max-w-lg overflow-hidden rounded-xl border border-slate-200/60 bg-white p-10 text-center dark:border-slate-800/60 dark:bg-slate-900"
      >
        <div
          class="mx-auto mb-8 flex h-20 w-20 items-center justify-center rounded-xl text-4xl"
          :class="isDanger ? 'bg-rose-50 text-rose-500 dark:bg-rose-500/10' : 'bg-nc-accent-soft text-nc-accent-text'"
          aria-hidden="true"
        >
          <i v-if="isBi" class="bi text-4xl align-middle" :class="resolvedIcon"></i>
          <template v-else>{{ resolvedIcon }}</template>
        </div>

        <h3 class="mb-3 text-2xl font-black tracking-tight text-slate-900 dark:text-white">{{ title }}</h3>
        <p class="mb-10 px-2 text-sm font-medium leading-relaxed text-slate-500 dark:text-slate-400">
          <slot>{{ message }}</slot>
        </p>

        <div class="flex items-center gap-4">
          <button
            type="button"
            class="flex-1 rounded-xl bg-slate-50 py-4 text-[11px] font-black uppercase tracking-widest text-slate-500 transition-colors hover:bg-slate-100 active:scale-95 dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700"
            @click="cancel"
          >
            {{ cancelLabel }}
          </button>
          <button
            type="button"
            class="flex-1 rounded-xl py-4 text-[11px] font-black uppercase tracking-widest text-white transition-colors active:scale-95"
            :class="isDanger ? 'bg-rose-500 hover:bg-rose-600' : 'bg-nc-accent hover:opacity-90'"
            :disabled="processing"
            @click="$emit('confirm')"
          >
            {{ processing ? 'Working…' : confirmLabel }}
          </button>
        </div>
      </div>
    </div>
  </transition>
</template>

<script setup>
import { computed } from 'vue'
import { icons } from '@/config/icons'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  title: { type: String, default: 'Are you sure?' },
  message: { type: String, default: '' },
  confirmLabel: { type: String, default: 'Confirm' },
  cancelLabel: { type: String, default: 'Cancel' },
  // 'danger' for deletes, 'primary' for neutral confirmations.
  variant: { type: String, default: 'danger' },
  icon: { type: String, default: '' },
  processing: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue', 'confirm', 'cancel'])

const isDanger = computed(() => props.variant === 'danger')
const resolvedIcon = computed(() => props.icon || (isDanger.value ? icons.ui.warning : 'bi-question-circle'))
const isBi = computed(() => resolvedIcon.value.startsWith('bi-'))

const cancel = () => {
  emit('update:modelValue', false)
  emit('cancel')
}
</script>
