<template>
  <VendorLayout title="My Profile" :store="store">
    <div class="space-y-8">
      <PageHeader :icon="icons.auth.person" title="My profile" subtitle="Your personal details and account security" />

      <div class="grid grid-cols-1 gap-8 xl:grid-cols-3">
        <!-- Identity card -->
        <aside class="space-y-6">
          <div class="rounded-xl border border-slate-200/60 bg-white p-6 text-center dark:border-slate-800/60 dark:bg-slate-900">
            <label class="group relative mx-auto block h-20 w-20 cursor-pointer" aria-label="Change profile picture">
              <UserAvatar :src="avatarPreview || user?.avatar" :name="user?.name" class="h-20 w-20 rounded-2xl bg-nc-accent text-3xl" />
              <span class="absolute inset-0 flex items-center justify-center rounded-2xl bg-slate-950/50 text-xs text-white opacity-0 transition-opacity group-hover:opacity-100">
                <i class="bi bi-camera-fill" aria-hidden="true"></i>
              </span>
              <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="selectAvatar" />
            </label>
            <p v-if="profileForm.errors.avatar" class="mt-3 text-[11px] font-bold text-rose-500">{{ profileForm.errors.avatar }}</p>
            <div class="mt-4 text-base font-black text-slate-900 dark:text-white">{{ user?.name || 'Vendor' }}</div>
            <div class="mt-1 text-[11px] font-medium text-slate-400">{{ user?.email }}</div>
            <div class="mt-3 inline-flex rounded-full bg-nc-accent-soft px-3 py-1 text-[10px] font-black uppercase tracking-widest text-nc-accent-text">
              {{ store.name || 'Vendor account' }}
            </div>
          </div>

          <div class="rounded-xl border border-slate-200/60 bg-white p-6 dark:border-slate-800/60 dark:bg-slate-900">
            <h2 class="mb-3 text-sm font-black uppercase tracking-widest text-slate-500 dark:text-slate-400">Face sign-in</h2>
            <p class="text-[11px] font-medium text-slate-400">
              {{ user?.face_verified
                ? 'Face sign-in is enabled for this account.'
                : 'Enroll your face to sign in without typing a password.' }}
            </p>
            <div class="mt-4 flex items-center gap-3">
              <span
                class="rounded-full px-3 py-1 text-[10px] font-black uppercase tracking-widest"
                :class="user?.face_verified
                  ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400'
                  : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'"
              >
                {{ user?.face_verified ? 'Enabled' : 'Not enrolled' }}
              </span>
              <Link :href="route('face.enroll')" class="text-[10px] font-black uppercase tracking-widest text-nc-accent-text hover:underline">
                {{ user?.face_verified ? 'Manage' : 'Enroll now' }}
              </Link>
            </div>
          </div>

          <button
            type="button"
            class="w-full rounded-xl border border-rose-100 bg-white py-4 text-[10px] font-black uppercase tracking-[0.2em] text-rose-500 transition-colors hover:bg-rose-500 hover:text-white dark:border-rose-500/20 dark:bg-slate-900"
            @click="showLogout = true"
          >
            <i class="bi" :class="icons.ui.logout" aria-hidden="true"></i> Sign out
          </button>
        </aside>

        <!-- Forms -->
        <div class="space-y-8 xl:col-span-2">
          <form class="rounded-xl border border-slate-200/60 bg-white p-6 dark:border-slate-800/60 dark:bg-slate-900" @submit.prevent="saveProfile">
            <h2 class="mb-5 text-sm font-black uppercase tracking-widest text-slate-500 dark:text-slate-400">Personal details</h2>

            <div class="space-y-5">
              <div>
                <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Full name</label>
                <input v-model="profileForm.name" type="text" class="field" />
                <p v-if="profileForm.errors.name" class="mt-2 text-[11px] font-bold text-rose-500">{{ profileForm.errors.name }}</p>
              </div>

              <div>
                <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Contact number</label>
                <input v-model="profileForm.phone" type="text" class="field" placeholder="e.g. 0917 000 0000" />
                <p v-if="profileForm.errors.phone" class="mt-2 text-[11px] font-bold text-rose-500">{{ profileForm.errors.phone }}</p>
              </div>

              <div>
                <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">E-mail (read only)</label>
                <input :value="user?.email" type="email" class="field opacity-60" readonly />
              </div>
            </div>

            <button
              type="submit"
              :disabled="profileForm.processing"
              class="mt-6 rounded-xl bg-nc-accent px-6 py-3.5 text-[10px] font-black uppercase tracking-widest text-white transition-opacity hover:opacity-90 disabled:opacity-50"
            >
              {{ profileForm.processing ? 'Saving…' : 'Save details' }}
            </button>
          </form>

          <form class="rounded-xl border border-slate-200/60 bg-white p-6 dark:border-slate-800/60 dark:bg-slate-900" @submit.prevent="savePassword">
            <h2 class="mb-5 text-sm font-black uppercase tracking-widest text-slate-500 dark:text-slate-400">Change password</h2>

            <div class="space-y-5">
              <div>
                <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Current password</label>
                <input v-model="passwordForm.current_password" type="password" class="field" autocomplete="current-password" />
                <p v-if="passwordForm.errors.current_password" class="mt-2 text-[11px] font-bold text-rose-500">{{ passwordForm.errors.current_password }}</p>
              </div>

              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                  <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">New password</label>
                  <input v-model="passwordForm.password" type="password" class="field" autocomplete="new-password" />
                  <p v-if="passwordForm.errors.password" class="mt-2 text-[11px] font-bold text-rose-500">{{ passwordForm.errors.password }}</p>
                </div>
                <div>
                  <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Confirm password</label>
                  <input v-model="passwordForm.password_confirmation" type="password" class="field" autocomplete="new-password" />
                </div>
              </div>
            </div>

            <button
              type="submit"
              :disabled="passwordForm.processing"
              class="mt-6 rounded-xl bg-nc-accent px-6 py-3.5 text-[10px] font-black uppercase tracking-widest text-white transition-opacity hover:opacity-90 disabled:opacity-50"
            >
              {{ passwordForm.processing ? 'Updating…' : 'Update password' }}
            </button>
          </form>
        </div>
      </div>
    </div>

    <ConfirmDialog
      v-model="showLogout"
      variant="primary"
      :icon="icons.auth.wave"
      title="Ready to sign out?"
      message="You will be returned to the vendor login page."
      confirm-label="Yes, sign out"
      cancel-label="Stay here"
      @confirm="logout"
    />
  </VendorLayout>
</template>

<script setup>
import { computed, ref } from 'vue'
import { Link, router, useForm, usePage } from '@inertiajs/vue3'
import VendorLayout from '@/Layouts/VendorLayout.vue'
import PageHeader from '@/Components/PageHeader.vue'
import ConfirmDialog from '@/Components/ConfirmDialog.vue'
import UserAvatar from '@/Components/UserAvatar.vue'
import { icons } from '@/config/icons'

defineProps({
  store: { type: Object, default: () => ({}) },
})

const page = usePage()
const user = computed(() => page.props.auth?.user || null)

const showLogout = ref(false)
const avatarPreview = ref('')

const profileForm = useForm({
  name: user.value?.name || '',
  phone: user.value?.phone || '',
  avatar: null,
})

const passwordForm = useForm({
  current_password: '',
  password: '',
  password_confirmation: '',
})

const saveProfile = () => {
  profileForm.transform((data) => ({
    ...data,
    _method: 'patch',
  })).post(route('vendor.profile.update'), {
    forceFormData: true,
    preserveScroll: true,
  })
}

const selectAvatar = (event) => {
  const file = event.target.files?.[0] || null
  profileForm.avatar = file

  if (avatarPreview.value) URL.revokeObjectURL(avatarPreview.value)
  avatarPreview.value = file ? URL.createObjectURL(file) : ''
}

const savePassword = () => {
  passwordForm.put(route('vendor.profile.password'), {
    preserveScroll: true,
    onSuccess: () => passwordForm.reset(),
  })
}

const logout = () => {
  showLogout.value = false
  router.post(route('logout'), {}, {
    preserveState: false,
  })
}
</script>

<style scoped>
.field {
  @apply w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-medium text-slate-800 outline-none transition-colors focus:border-nc-accent focus:ring-2 focus:ring-nc-focus dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-100;
}
</style>
