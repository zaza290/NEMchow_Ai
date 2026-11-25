<template>
  <div class="pointer-events-none fixed left-1/2 top-24 z-[130] w-full max-w-md -translate-x-1/2 space-y-3 px-6">
    <transition-group
      enter-active-class="transition ease-out duration-300"
      enter-from-class="opacity-0 -translate-y-6 scale-95"
      enter-to-class="opacity-100 translate-y-0 scale-100"
      leave-active-class="transition ease-in duration-200"
      leave-from-class="opacity-100 translate-y-0 scale-100"
      leave-to-class="opacity-0 -translate-y-6 scale-95"
    >
      <div
        v-for="toast in visible"
        :key="toast.key"
        class="pointer-events-auto flex items-start gap-4 rounded-xl border border-slate-200/60 bg-white p-5 dark:border-slate-800/60 dark:bg-slate-900"
      >
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-xl" :class="toast.bg" aria-hidden="true">
          <i class="bi" :class="toast.icon"></i>
        </div>
        <div class="min-w-0 flex-1">
          <p class="text-[11px] font-black uppercase tracking-widest text-slate-900 dark:text-white">{{ toast.title }}</p>
          <p class="mt-0.5 break-words text-xs font-medium text-slate-500 dark:text-slate-400">{{ toast.message }}</p>
        </div>
        <button
          type="button"
          class="text-slate-300 transition-colors hover:text-slate-500"
          aria-label="Dismiss notification"
          @click="dismiss(toast.key)"
        >
          <i class="bi" :class="icons.ui.close"></i>
        </button>
      </div>
    </transition-group>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { icons } from '@/config/icons'

const props = defineProps({
  // Auto-dismiss delay in ms (0 keeps the toast until dismissed).
  timeout: { type: Number, default: 5000 },
})

const page = usePage()
const visible = ref([])

const push = (type, message) => {
  if (!message) return
  const key = `${type}-${Date.now()}-${Math.random().toString(36).slice(2, 7)}`
  const meta = type === 'error'
    ? { icon: icons.ui.error, title: 'Something went wrong', bg: 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400' }
    : { icon: icons.ui.success, title: 'Success', bg: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400' }

  visible.value.push({ key, type, message, ...meta })

  if (props.timeout > 0) {
    setTimeout(() => dismiss(key), props.timeout)
  }
}

const dismiss = (key) => {
  visible.value = visible.value.filter((t) => t.key !== key)
}

// Inertia flash props -> toasts. Works for both string and `{ success, error }`.
watch(
  () => page.props.flash,
  (flash) => {
    if (!flash) return
    if (flash.success) push('success', flash.success)
    if (flash.error) push('error', flash.error)
  },
  { immediate: true, deep: true },
)

// Validation errors also surface as a toast so the user is never left guessing.
watch(
  () => page.props.errors,
  (errors) => {
    const first = errors && Object.values(errors)[0]
    if (first) push('error', first)
  },
  { immediate: true, deep: true },
)

defineExpose({ push })
</script>
