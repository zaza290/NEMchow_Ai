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

          <h2 class="mb-2 text-3xl font-black tracking-tighter text-slate-900 dark:text-white">
            {{ candidate ? 'Confirm Your Account' : 'Face Sign In' }}
          </h2>

          <p class="text-[11px] font-black uppercase tracking-[0.15em] text-slate-500 dark:text-slate-400">
            {{ candidate ? 'Please verify the matched account' : 'Look at the camera to continue' }}
          </p>
        </div>

        <div
          v-if="serverMessage"
          class="mb-6 rounded-xl border border-rose-200 bg-rose-50 py-3 text-center text-xs font-bold text-rose-500"
        >
          {{ serverMessage }}
        </div>

        <!-- Account confirmation -->
        <div v-if="candidate" class="space-y-6">
          <div class="rounded-2xl border border-slate-200 bg-slate-50 p-6 text-center dark:border-slate-700 dark:bg-slate-900/50">
            <div class="mx-auto mb-4 flex h-20 w-20 items-center justify-center rounded-full bg-nc-accent/10">
              <i class="bi text-4xl text-nc-accent" :class="icons.auth.smile"></i>
            </div>

            <p class="mb-2 text-[10px] font-black uppercase tracking-widest text-slate-400">
              Matched account
            </p>

            <h3 class="text-xl font-black text-slate-900 dark:text-white">
              {{ candidate.name }}
            </h3>

            <p class="mt-3 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
              Is this your account? Confirm only if you recognize the name shown above.
            </p>
          </div>

          <button
            type="button"
            :disabled="confirmForm.processing"
            class="w-full rounded-xl bg-nc-accent px-6 py-4 text-xs font-black uppercase tracking-widest text-white transition-colors hover:bg-nc-accent-hover disabled:cursor-not-allowed disabled:opacity-50"
            @click="confirmAccount"
          >
            {{ confirmForm.processing ? 'Signing in...' : 'Yes, this is my account' }}
          </button>

          <button
            type="button"
            :disabled="cancelForm.processing || confirmForm.processing"
            class="w-full rounded-xl border border-slate-300 px-6 py-4 text-xs font-black uppercase tracking-widest text-slate-600 transition-colors hover:bg-slate-100 disabled:opacity-50 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-800"
            @click="cancelMatch"
          >
            Not me
          </button>
        </div>

        <!-- Face scanning -->
        <div v-else class="space-y-6">
          <FaceCapture
            ref="captureRef"
            :script-url="scriptUrl"
            :models-url="modelsUrl"
            :descriptor-length="descriptorLength"
            :threshold="threshold"
            label="Start face sign in"
            @captured="onCaptured"
          />

          <p v-if="identifyForm.processing" class="text-center text-[10px] font-black uppercase tracking-widest text-slate-400">
            Identifying your account...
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
          <Link
            :href="route('login')"
            class="font-black text-nc-accent-text hover:text-nc-accent-hover hover:underline"
          >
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

const props = defineProps({
  threshold: { type: Number, default: 0.5 },
  descriptorLength: { type: Number, default: 128 },
  scriptUrl: { type: String, required: true },
  modelsUrl: { type: String, required: true },
  candidate: { type: Object, default: null },
})

const page = usePage()
const captureRef = ref(null)

const identifyForm = useForm({
  descriptor: null,
})

const confirmForm = useForm({})
const cancelForm = useForm({})

const serverMessage = computed(() => {
  const errors = page.props.errors || {}
  return errors.face || ''
})

const onCaptured = (descriptor) => {
  identifyForm.clearErrors()
  identifyForm.descriptor = descriptor

  identifyForm.post(route('face.login.identify'), {
    onError: () => captureRef.value?.reset(),
  })
}

const confirmAccount = () => {
  confirmForm.post(route('face.login.confirm.submit'))
}

const cancelMatch = () => {
  cancelForm.post(route('face.login.cancel'))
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
