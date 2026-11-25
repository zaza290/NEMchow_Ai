<template>
  <div class="auth-root min-h-screen relative flex items-center justify-center p-6 overflow-hidden">
    <!-- Premium Unsplash Background -->
    <div class="absolute inset-0 z-0">
      <img
        src="https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=1920&q=80"
        class="w-full h-full object-cover scale-105 animate-slow-zoom"
        alt="Background"
      />
      <div class="absolute inset-0 bg-slate-900/40"></div>
    </div>

    <div class="relative z-10 w-full max-w-[500px] animate-fade-in-up">
      <div class="bg-[var(--color-surface)] p-10 sm:p-12 rounded-xl border-white/20 dark:border-slate-700/30 max-h-[90vh] overflow-y-auto custom-scrollbar">
        <div class="text-center mb-10">
          <div class="mb-6 inline-flex h-20 w-20 -rotate-3 items-center justify-center rounded-[2rem] bg-nc-accent p-4 text-4xl text-white transition-transform duration-500 hover:rotate-6">
            <BrandIcon :value="brand.brand.customer" label="NEMChow AI" class="h-full w-full" />
          </div>
          <h2 class="text-3xl font-black text-slate-900 dark:text-white tracking-tighter mb-2">Create Account</h2>
          <p class="text-sm font-medium text-slate-500 dark:text-slate-400 uppercase tracking-[0.15em]">Join the NEMChow AI Community</p>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
          <div class="space-y-2">
            <label class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest ml-4">Full Name</label>
            <input v-model="form.name" type="text" placeholder="Juan Dela Cruz" class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-none rounded-xl text-sm font-bold text-slate-700 dark:text-white focus:ring-4 focus:ring-blue-500/10 transition-all" />
            <span v-if="form.errors.name" class="text-[10px] font-bold text-rose-500 ml-4">{{ form.errors.name }}</span>
          </div>

          <div class="space-y-2">
            <label class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest ml-4">NEMSU Email</label>
            <input v-model="form.email" type="email" placeholder="name@nemsu.edu.ph" class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-none rounded-xl text-sm font-bold text-slate-700 dark:text-white focus:ring-4 focus:ring-blue-500/10 transition-all" />
            <span v-if="form.errors.email" class="text-[10px] font-bold text-rose-500 ml-4">{{ form.errors.email }}</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div class="space-y-2">
              <label class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest ml-4">ID Number (Optional)</label>
              <input v-model="form.student_id" type="text" placeholder="e.g. 2024-00001" class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-none rounded-xl text-sm font-bold text-slate-700 dark:text-white focus:ring-4 focus:ring-blue-500/10 transition-all" />
              <span v-if="form.errors.student_id" class="text-[10px] font-bold text-rose-500 ml-4">{{ form.errors.student_id }}</span>
            </div>
            <div class="space-y-2">
              <label class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest ml-4">Phone</label>
              <input v-model="form.phone" type="text" placeholder="09XXXXXXXXX" class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-none rounded-xl text-sm font-bold text-slate-700 dark:text-white focus:ring-4 focus:ring-blue-500/10 transition-all" />
              <span v-if="form.errors.phone" class="text-[10px] font-bold text-rose-500 ml-4">{{ form.errors.phone }}</span>
            </div>
          </div>

          <div class="space-y-2">
            <label class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest ml-4">Department / College</label>
            <input v-model="form.department" type="text" placeholder="e.g. BSIT, BSED" class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-none rounded-xl text-sm font-bold text-slate-700 dark:text-white focus:ring-4 focus:ring-blue-500/10 transition-all" />
            <span v-if="form.errors.department" class="text-[10px] font-bold text-rose-500 ml-4">{{ form.errors.department }}</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div class="space-y-2">
              <label class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest ml-4">Password</label>
              <input v-model="form.password" :type="showPass ? 'text' : 'password'" placeholder="Min. 8 char" class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-none rounded-xl text-sm font-bold text-slate-700 dark:text-white focus:ring-4 focus:ring-blue-500/10 transition-all" />
              <span v-if="form.errors.password" class="text-[10px] font-bold text-rose-500 ml-4">{{ form.errors.password }}</span>
            </div>
            <div class="space-y-2">
              <label class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest ml-4">Confirm</label>
              <input v-model="form.password_confirmation" :type="showPass ? 'text' : 'password'" placeholder="Re-enter" class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-none rounded-xl text-sm font-bold text-slate-700 dark:text-white focus:ring-4 focus:ring-blue-500/10 transition-all" />
            </div>
          </div>

          <!-- Optional: face sign-in (skippable) -->
          <div v-if="faceEnabled" class="rounded-xl border border-slate-200 dark:border-slate-700/50 p-5 space-y-4">
            <div class="flex items-start justify-between gap-4">
              <div>
                <p class="text-[10px] font-black text-slate-700 dark:text-white uppercase tracking-widest">Optional: sign in with your face</p>
                <p class="mt-1 text-[11px] font-medium text-slate-500 dark:text-slate-400">
                  Skip this if you prefer. Your password always works too.
                </p>
              </div>
              <button
                v-if="!faceSignIn"
                type="button"
                class="shrink-0 rounded-xl border border-nc-accent px-4 py-2 text-[10px] font-black uppercase tracking-widest text-nc-accent-text transition-colors hover:bg-nc-accent-soft"
                @click="enableFace"
              >
                Add face
              </button>
              <button
                v-else
                type="button"
                class="shrink-0 rounded-xl border border-slate-200 px-4 py-2 text-[10px] font-black uppercase tracking-widest text-slate-400 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
                @click="disableFace"
              >
                Skip
              </button>
            </div>

            <template v-if="faceSignIn">
              <label class="flex items-start gap-3 cursor-pointer">
                <input v-model="faceConsent" type="checkbox" class="mt-0.5 w-4 h-4 rounded border-slate-300 text-nc-accent focus:ring-blue-500/20" />
                <span class="text-[11px] font-bold text-slate-600 dark:text-slate-300">
                  I agree that an encrypted numeric face signature is stored on my account.
                  No photo or video is kept, and I can remove it later from my profile.
                </span>
              </label>

              <FaceCapture
                v-if="faceConsent"
                ref="captureRef"
                :script-url="scriptUrl"
                :models-url="modelsUrl"
                :descriptor-length="descriptorLength"
                :threshold="threshold"
                label="Start camera"
                @captured="onFaceCaptured"
              />
              <p v-else class="rounded-xl border border-dashed border-slate-200 py-4 text-center text-[11px] font-medium text-slate-400 dark:border-slate-700">
                Tick the consent box to open the camera.
              </p>

              <p v-if="faceError" class="text-[11px] font-bold text-rose-500">{{ faceError }}</p>
              <p v-else-if="faceDescriptor" class="text-[11px] font-bold text-emerald-600">
                Face captured — it will be saved when you create your account.
              </p>
              <p v-else-if="faceConsent" class="text-[11px] font-medium text-slate-400">
                No face captured yet — you can still create your account without it.
              </p>

              <!-- Phone camera help -->
              <details class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 dark:border-slate-700/50 dark:bg-slate-900/40">
                <summary class="cursor-pointer text-[10px] font-black uppercase tracking-widest text-slate-600 dark:text-slate-300">
                  No camera on this laptop? Use your phone camera
                </summary>
                <ol class="mt-3 space-y-2 pl-5 text-[11px] font-medium leading-relaxed text-slate-500 dark:text-slate-400 list-decimal">
                  <li>
                    On your Android phone, enable <strong>Developer options</strong>, then <strong>USB debugging</strong>
                    (Settings &rsaquo; About phone &rsaquo; tap <strong>Build number</strong> 7 times, then
                    Settings &rsaquo; Developer options &rsaquo; <strong>USB debugging</strong>).
                  </li>
                  <li>
                    Connect the phone to the laptop with a USB cable and tap <strong>“Allow”</strong> on the phone's
                    USB debugging prompt.
                  </li>
                  <li>
                    On the laptop, run: <code class="rounded bg-slate-200 px-1 py-0.5 text-[10px] dark:bg-slate-700">adb reverse tcp:8000 tcp:8000</code>
                    (install Android platform-tools if <code>adb</code> is missing).
                  </li>
                  <li>
                    Start the app on the laptop:
                    <code class="rounded bg-slate-200 px-1 py-0.5 text-[10px] dark:bg-slate-700">php artisan serve --host=127.0.0.1 --port=8000</code>
                  </li>
                  <li>
                    On the phone's Chrome, open
                    <code class="rounded bg-slate-200 px-1 py-0.5 text-[10px] dark:bg-slate-700">http://localhost:8000/register</code>.
                    Chrome treats <code>localhost</code> as a secure origin, so the camera works without HTTPS.
                  </li>
                  <li>Allow camera access when Chrome asks, then complete the face step on the phone.</li>
                </ol>
                <p class="mt-3 text-[10px] font-medium text-slate-400 dark:text-slate-500">
                  Tip: without a camera you can still finish registration — just tick nothing here and use e-mail + password.
                </p>
              </details>
            </template>
          </div>

          <button
            type="submit"
            :disabled="form.processing"
            class="w-full py-5 bg-nc-accent text-white text-sm font-black uppercase tracking-widest rounded-xl hover:bg-nc-accent-hover hover:scale-[1.02] transition-all active:scale-95 disabled:opacity-50 disabled:grayscale"
          >
            {{ form.processing ? 'Registering...' : 'Create Account' }}
          </button>
        </form>

        <div class="relative my-8">
          <div class="absolute inset-0 flex items-center">
            <div class="w-full border-t border-slate-200 dark:border-slate-700/50"></div>
          </div>
          <div class="relative flex justify-center text-xs uppercase">
            <span class="bg-white dark:bg-slate-800 px-4 text-slate-500 font-black tracking-widest">OR</span>
          </div>
        </div>

        <a
          :href="route('auth.google')"
          :target="isEmbedded ? '_blank' : null"
          :rel="isEmbedded ? 'noopener noreferrer' : null"
          class="w-full py-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700/50 flex items-center justify-center gap-3 rounded-xl text-sm font-black text-slate-700 dark:text-white hover:scale-[1.02] transition-all active:scale-95 group"
        >
          <svg class="w-5 h-5 group-hover:animate-bounce" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
            <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
            <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z" fill="#FBBC05"/>
            <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
          </svg>
          Continue with Google
        </a>

        <p class="text-center mt-10 text-sm font-bold text-slate-500 dark:text-slate-400">
          Already have an account? <Link :href="route('login')" class="text-nc-accent-text hover:text-nc-accent-hover font-black hover:underline">Sign In</Link>
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useForm, Link } from '@inertiajs/vue3'
import FaceCapture from '@/Components/FaceCapture.vue'
import BrandIcon from '@/Components/BrandIcon.vue'
import { brand } from '@/config/brand'

defineProps({
  faceEnabled: { type: Boolean, default: false },
  threshold: { type: Number, default: 0.5 },
  descriptorLength: { type: Number, default: 128 },
  scriptUrl: { type: String, default: '' },
  modelsUrl: { type: String, default: '' },
})

const showPass = ref(false)

const form = useForm({
  name: '',
  email: '',
  student_id: '',
  phone: '',
  department: '',
  password: '',
  password_confirmation: '',
})

// Optional face sign-in step.
const faceSignIn = ref(false)
const faceConsent = ref(false)
const faceDescriptor = ref(null)
const faceError = ref('')
const captureRef = ref(null)
const isEmbedded = typeof window !== 'undefined' && window.self !== window.top

const enableFace = () => {
  faceSignIn.value = true
  faceError.value = ''
}

const disableFace = () => {
  faceSignIn.value = false
  faceConsent.value = false
  faceDescriptor.value = null
  faceError.value = ''
  captureRef.value?.reset()
}

const onFaceCaptured = (descriptor) => {
  faceDescriptor.value = descriptor
  faceError.value = ''
}

const submit = () => {
  if (faceSignIn.value && !faceConsent.value) {
    faceError.value = 'Tick the consent box to use face sign-in, or turn it off.'
    return
  }

  // Face fields are only sent when the user opted in; the backend treats them
  // as optional so a missing camera never blocks registration.
  form
    .transform((data) => ({
      ...data,
      face_descriptor: faceSignIn.value ? faceDescriptor.value : undefined,
      face_consent: faceSignIn.value ? faceConsent.value : undefined,
    }))
    .post(route('register'), {
      onFinish: () => form.reset('password', 'password_confirmation'),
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
  @apply bg-slate-200 dark:bg-slate-700 rounded-full;
}
</style>
