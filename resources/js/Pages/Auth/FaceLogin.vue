<template>
  <div class="auth-root relative flex min-h-screen items-center justify-center overflow-hidden p-6">
    <div class="absolute inset-0 z-0">
      <img
        src="https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=1920&q=80"
        class="h-full w-full scale-105 object-cover animate-slow-zoom"
        alt="Background"
      />
      <div class="absolute inset-0 bg-slate-900/50"></div>
    </div>

    <div class="relative z-10 w-full max-w-[460px] animate-fade-in-up">
      <div class="max-h-[92vh] overflow-y-auto rounded-xl bg-[var(--color-surface)] p-8 custom-scrollbar sm:p-10">
        <div class="mb-8 text-center">
          <div class="mb-5 inline-flex h-20 w-20 -rotate-3 items-center justify-center rounded-[2rem] bg-nc-accent transition-transform duration-500 hover:rotate-6">
            <i class="bi text-4xl align-middle text-white" :class="icons.auth.smile"></i>
          </div>
          <h2 class="mb-2 text-3xl font-black tracking-tighter text-slate-900 dark:text-white">Face Sign In</h2>
          <p class="text-[11px] font-black uppercase tracking-[0.15em] text-slate-500 dark:text-slate-400">
            Look at the camera to continue
          </p>
        </div>

        <!-- Server / validation feedback -->
        <div
          v-if="serverMessage"
          class="mb-6 rounded-xl border border-rose-200 bg-rose-50 py-3 text-center text-xs font-bold text-rose-500"
        >
          {{ serverMessage }}
        </div>

        <div class="space-y-6">
          <div class="space-y-2">
            <label for="email" class="ml-4 text-[10px] font-black uppercase tracking-widest text-slate-400 dark:text-slate-500">
              NEMSU Email
            </label>
            <input
              id="email"
              v-model="form.email"
              type="email"
              placeholder="name@nemsu.edu.ph"
              class="w-full rounded-xl border-none bg-slate-50 px-6 py-4 text-sm font-bold text-slate-700 transition-all focus:ring-4 focus:ring-blue-500/10 dark:bg-slate-900/50 dark:text-white"
              :class="{ 'ring-2 ring-rose-500/50': form.errors.email }"
            />
            <span v-if="form.errors.email" class="ml-4 text-[10px] font-bold text-rose-500">{{ form.errors.email }}</span>
          </div>

          <FaceCapture
            ref="captureRef"
            :script-url="scriptUrl"
            :models-url="modelsUrl"
            :descriptor-length="descriptorLength"
            :threshold="threshold"
            label="Start face sign in"
            @captured="onCaptured"
          />

          <p v-if="form.processing" class="text-center text-[10px] font-black uppercase tracking-widest text-slate-400">
            Verifying your face…
          </p>
        </div>

        <div class="relative my-8">
          <div class="absolute inset-0 flex items-center">
            <div class="w-full border-t border-slate-200 dark:border-slate-700/50"></div>
          </div>
          <div class="relative flex justify-center text-xs uppercase">
            <span class="bg-white px-4 font-black tracking-widest text-slate-500 dark:bg-slate-800">OR</span>
          </div>
        </div>

        <p class="text-center text-sm font-bold text-slate-500 dark:text-slate-400">
          Prefer your password?
          <Link :href="route('login')" class="font-black text-nc-accent-text hover:text-nc-accent-hover hover:underline">
            Sign in normally
          </Link>
        </p>

        <p class="mt-6 text-center text-[10px] font-medium leading-relaxed text-slate-400">
          Only a numeric face signature is compared. No photo or video is stored.
          Facial data is processed in your browser.
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { Link, useForm, usePage } from '@inertiajs/vue3'
import FaceCapture from '@/Components/FaceCapture.vue'
import { icons } from '@/config/icons'

defineProps({
  threshold: { type: Number, default: 0.5 },
  descriptorLength: { type: Number, default: 128 },
  scriptUrl: { type: String, required: true },
  modelsUrl: { type: String, required: true },
})

const page = usePage()
const captureRef = ref(null)

const form = useForm({
  email: '',
  descriptor: null,
})

const serverMessage = computed(() => {
  const errors = page.props.errors || {}
  return errors.face || errors.email || ''
})

const onCaptured = (descriptor) => {
  if (!form.email) {
    captureRef.value?.reset()
    form.setError('email', 'Enter your e-mail address before scanning your face.')
    return
  }

  form.clearErrors()
  form.descriptor = descriptor

  form.post(route('face.login'), {
    onError: () => captureRef.value?.reset(),
  })
}
</script>

<style scoped>
.animate-slow-zoom {
  animation: slow-zoom 20s ease-in-out infinite alternate;
}

@keyframes slow-zoom {
  from { transform: scale(1); }
  to { transform: scale(1.1); }
}

.animate-fade-in-up {
  animation: fade-in-up 0.8s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes fade-in-up {
  from { opacity: 0; transform: translateY(20px); }
  to { opacity: 1; transform: translateY(0); }
}

.custom-scrollbar::-webkit-scrollbar {
  width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  @apply rounded-full bg-slate-200 dark:bg-slate-700;
}
</style>
