<template>
  <div class="flex min-h-screen items-center justify-center bg-nc-base px-4 py-12 dark:bg-slate-950">
    <div class="w-full max-w-md">
      <div class="mb-8 text-center">
        <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-nc-accent p-3 text-3xl text-white">
          <BrandIcon :value="brand.brand.vendor" label="NEMChow AI" class="h-full w-full" />
        </div>
        <h1 class="text-2xl font-black tracking-tight text-slate-900 dark:text-white">Vendor Console</h1>
        <p class="mt-2 text-xs font-black uppercase tracking-[0.2em] text-nc-accent-text">NEMChow AI</p>
      </div>

      <div class="rounded-xl border border-slate-200/60 bg-white p-8 dark:border-slate-800/60 dark:bg-slate-900">
        <div
          v-if="status"
          class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-400"
        >
          {{ status }}
        </div>

        <form class="space-y-5" @submit.prevent="submit">
          <div>
            <label for="email" class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">
              Vendor e-mail
            </label>
            <input
              id="email"
              v-model="form.email"
              type="email"
              required
              autofocus
              autocomplete="username"
              class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-medium text-slate-800 outline-none transition-colors focus:border-nc-accent focus:ring-2 focus:ring-nc-focus dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-100"
              placeholder="vendor1@nemsu.test"
            />
            <p v-if="form.errors.email" class="mt-2 text-[11px] font-bold text-rose-500">{{ form.errors.email }}</p>
          </div>

          <div>
            <label for="password" class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">
              Password
            </label>
            <input
              id="password"
              v-model="form.password"
              type="password"
              required
              autocomplete="current-password"
              class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-medium text-slate-800 outline-none transition-colors focus:border-nc-accent focus:ring-2 focus:ring-nc-focus dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-100"
              placeholder="••••••••"
            />
            <p v-if="form.errors.password" class="mt-2 text-[11px] font-bold text-rose-500">{{ form.errors.password }}</p>
          </div>

          <label class="flex items-center gap-3 text-xs font-bold text-slate-500 dark:text-slate-400">
            <input
              v-model="form.remember"
              type="checkbox"
              class="h-4 w-4 rounded border-slate-300 text-nc-accent focus:ring-nc-focus dark:border-slate-700 dark:bg-slate-800"
            />
            Remember this device
          </label>

          <button
            type="submit"
            class="w-full rounded-xl bg-nc-accent py-4 text-[11px] font-black uppercase tracking-[0.2em] text-white transition-opacity hover:opacity-90 active:scale-[0.98] disabled:opacity-50"
            :disabled="form.processing"
          >
            {{ form.processing ? 'Signing in…' : 'Sign in to my store' }}
          </button>
        </form>
      </div>

      <div class="mt-8 space-y-3 text-center text-[11px] font-bold text-slate-400">
        <p>
          Customer account?
          <Link :href="route('login')" class="font-black text-nc-accent-text hover:underline">Use the main sign-in</Link>
        </p>
        <p>
          <Link :href="route('face.login')" class="font-black text-nc-accent-text hover:underline">Sign in with face</Link>
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import BrandIcon from '@/Components/BrandIcon.vue'
import { brand } from '@/config/brand'

defineProps({
  status: { type: String, default: '' },
})

const form = useForm({
  email: '',
  password: '',
  remember: false,
})

const submit = () => {
  form.post(route('vendor.login'), {
    onFinish: () => form.reset('password'),
  })
}
</script>
