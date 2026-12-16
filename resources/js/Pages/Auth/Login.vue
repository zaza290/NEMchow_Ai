<template>
  <div class="auth-root auth-login-root min-h-screen relative flex items-center justify-center overflow-x-hidden overflow-y-auto p-3 sm:p-6">
    <div class="auth-backdrop absolute inset-0 z-0" aria-hidden="true">
      <img
        src="/images/bground.jpg"
        class="auth-backdrop-image w-full h-full object-cover animate-slow-zoom"
        alt=""
      />
      <div class="auth-backdrop-wash absolute inset-0"></div>
      <div class="auth-backdrop-glow auth-backdrop-glow-top"></div>
      <div class="auth-backdrop-glow auth-backdrop-glow-bottom"></div>
      <div class="auth-backdrop-grid absolute inset-0"></div>
    </div>

    <div class="auth-card-wrap relative z-10 my-2 w-full max-w-[440px] animate-fade-in-up sm:my-6">
      <div class="bg-[var(--color-surface)] p-5 sm:p-10 rounded-2xl border border-white/20 dark:border-slate-700/30">
        <div class="text-center mb-5 sm:mb-10">
          <div class="mb-3 inline-flex h-14 w-14 sm:h-20 sm:w-20 items-center justify-center rounded-2xl bg-nc-accent p-2.5 text-3xl text-white">
            <BrandIcon :value="brand.brand.customer" label="NEMChow AI" class="h-full w-full" />
          </div>
          <h2 class="text-xl sm:text-3xl font-black text-slate-900 dark:text-white tracking-tight mb-1">Welcome Back</h2>
          <p class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-[0.12em]">NEMChow AI Admin</p>
        </div>

        <div v-if="status || $page.props.flash.error" class="status-msg mb-8 text-center py-3 rounded-xl font-bold text-sm"
             :class="status ? 'bg-[var(--color-primary-light)] text-[var(--color-success)] border border-[var(--color-success)]' : 'bg-rose-50 text-rose-600 border border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800'">
          {{ status || $page.props.flash.error }}
        </div>

        <div
          v-if="isMessengerBrowser"
          role="alert"
          class="mb-5 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900 dark:border-blue-800 dark:bg-blue-950/40 dark:text-blue-100"
        >
          <div class="flex items-center gap-2 font-black mb-2">
            <i class="bi bi-shield-check" aria-hidden="true"></i>
            Secure Google Sign-In
          </div>

          <p class="leading-relaxed">
            You're using Messenger's in-app browser. Google sign-in may be blocked here.
            For the best experience, open NEMChow AI in Google Chrome.
          </p>

          <p class="mt-2 text-xs font-semibold">
            Tap the three-dot menu in Messenger, then select "Open in browser" or
            "Open in Chrome" if available.
          </p>
        </div>
        <form @submit.prevent="submit" class="space-y-4 sm:space-y-6">
          <div class="space-y-2">
            <label for="email" class="text-[10px] font-black text-slate-600 dark:text-slate-300 uppercase tracking-widest ml-4">Email Address</label>
            <input
              id="email"
              v-model="form.email"
              type="email"
              placeholder="name@nemsu.edu.ph"
              class="w-full px-3 sm:px-6 py-3 sm:py-4 bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-bold text-slate-900 dark:text-white placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-blue-500 dark:focus:border-blue-400 focus:ring-4 focus:ring-blue-500/20 transition-all"
              :class="{ 'ring-2 ring-rose-500/50': form.errors.email }"
            />
            <span v-if="form.errors.email" class="text-[10px] font-bold text-rose-500 ml-4">{{ form.errors.email }}</span>
          </div>

          <div class="space-y-2">
            <label for="password" class="text-[10px] font-black text-slate-600 dark:text-slate-300 uppercase tracking-widest ml-4">Password</label>
            <div class="relative">
              <input
                id="password"
                v-model="form.password"
                :type="showPass ? 'text' : 'password'"
                placeholder="&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;"
                class="w-full px-4 sm:px-6 py-3.5 sm:py-4 pr-14 bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-bold text-slate-900 dark:text-white placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-blue-500 dark:focus:border-blue-400 focus:ring-4 focus:ring-blue-500/20 transition-all"
                :class="{ 'ring-2 ring-rose-500/50': form.errors.password }"
              />
              <button type="button" @click="showPass = !showPass" class="absolute right-2 top-1/2 flex h-11 w-11 -translate-y-1/2 items-center justify-center text-slate-400 hover:text-nc-accent-text transition-colors" aria-label="Toggle password visibility">
                <i class="bi text-xl" :class="showPass ? 'bi-eye-slash' : 'bi-eye'" aria-hidden="true"></i>
              </button>
            </div>
            <span v-if="form.errors.password" class="text-[10px] font-bold text-rose-500 ml-4">{{ form.errors.password }}</span>
          </div>

          <div class="flex items-center justify-between px-2">
            <label class="flex items-center gap-3 cursor-pointer group">
              <input type="checkbox" v-model="form.remember" class="w-5 h-5 rounded-lg border-none bg-slate-100 dark:bg-slate-800 text-nc-accent focus:ring-blue-500/20" />
              <span class="text-xs font-bold text-slate-500 dark:text-slate-400 group-hover:text-slate-700 dark:group-hover:text-slate-200 transition-colors">Remember me</span>
            </label>
            <Link v-if="canResetPassword" :href="route('password.request')" class="text-xs font-black text-nc-accent-text hover:text-nc-accent-hover hover:underline tracking-tight">Forgot password?</Link>
          </div>

          <button
            type="submit"
            :disabled="form.processing"
            class="w-full py-3.5 bg-nc-accent text-white text-xs font-black uppercase tracking-widest rounded-lg hover:bg-nc-accent-hover active:scale-[0.98] transition-all disabled:opacity-50"
          >
            {{ form.processing ? 'Verifying...' : 'Sign In Portal' }}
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

        <Link
          :href="route('face.login')"
          class="mt-4 w-full py-4 border-2 border-dashed border-slate-200 dark:border-slate-700 flex items-center justify-center gap-3 rounded-xl text-sm font-black text-slate-500 dark:text-slate-400 hover:border-nc-accent hover:text-nc-accent-text transition-all active:scale-95"
        >
          <i class="bi" :class="icons.auth.smile" aria-hidden="true"></i> Sign in with face
        </Link>

        <p class="text-center mt-10 text-sm font-bold text-slate-500 dark:text-slate-400">
          New here? <Link :href="route('register')" class="text-nc-accent-text hover:text-nc-accent-hover font-black hover:underline">Create Account</Link>
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useForm, Link } from '@inertiajs/vue3'
import BrandIcon from '@/Components/BrandIcon.vue'
import { icons } from '@/config/icons'
import { brand } from '@/config/brand'

defineProps({
  canResetPassword: Boolean,
  status: String,
})

const showPass = ref(false)
const isEmbedded = typeof window !== 'undefined' && window.self !== window.top
const isMessengerBrowser = typeof navigator !== 'undefined'
  && /FBAN|FBAV|FB_IAB|FB4A|Messenger/i.test(navigator.userAgent || '')

const form = useForm({
  email: '',
  password: '',
  remember: false,
})

const submit = () => {
  form.post(route('login'), {
    onFinish: () => form.reset('password'),
  })
}
</script>

<style scoped>
.auth-backdrop {
  overflow: hidden;
  background:
    radial-gradient(ellipse at 15% 15%, rgba(37, 99, 235, 0.22), transparent 42%),
    radial-gradient(ellipse at 86% 82%, rgba(79, 70, 229, 0.18), transparent 44%),
    linear-gradient(135deg, #071426 0%, #142847 52%, #080f1f 100%);
}

.auth-backdrop-image {
  opacity: 0.68;
  filter: saturate(0.9) contrast(1.05);
}

.auth-backdrop-wash {
  background:
    radial-gradient(ellipse at 18% 16%, rgba(37, 99, 235, 0.24), transparent 42%),
    radial-gradient(ellipse at 84% 82%, rgba(79, 70, 229, 0.2), transparent 44%),
    linear-gradient(115deg, rgba(5, 13, 28, 0.5), rgba(9, 24, 46, 0.46) 52%, rgba(5, 12, 25, 0.58));
}

.auth-backdrop-glow {
  position: absolute;
  width: min(44vw, 34rem);
  aspect-ratio: 1;
  border-radius: 9999px;
  filter: blur(100px);
  opacity: 0.2;
  pointer-events: none;
}

.auth-backdrop-glow-top {
  top: -24%;
  left: -12%;
  background: #2563eb;
}

.auth-backdrop-glow-bottom {
  right: -14%;
  bottom: -34%;
  background: #4f46e5;
}

.auth-backdrop-grid {
  opacity: 0.08;
  background-image:
    linear-gradient(rgba(191, 219, 254, 0.16) 1px, transparent 1px),
    linear-gradient(90deg, rgba(191, 219, 254, 0.16) 1px, transparent 1px);
  background-size: 72px 72px;
  mask-image: radial-gradient(ellipse at center, black 0%, transparent 78%);
  pointer-events: none;
}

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

@media (prefers-reduced-motion: reduce) {
  .animate-slow-zoom,
  .animate-fade-in-up {
    animation: none;
  }
}
</style>
