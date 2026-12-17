<template>
  <div class="min-h-screen bg-[var(--color-bg-base)] px-4 py-10">
    <div class="mx-auto w-full max-w-2xl">
      <Link
        :href="route('dashboard')"
        class="mb-6 inline-flex items-center gap-2 text-[10px] font-black uppercase tracking-widest text-slate-400 hover:text-nc-accent-text"
      >
        <i class="bi align-middle" :class="icons.ui.arrowLeft" aria-hidden="true"></i>
        Back to dashboard
      </Link>

      <div class="rounded-xl border border-slate-200/60 bg-white p-6 dark:border-slate-800/60 dark:bg-slate-900 sm:p-8">
        <div class="mb-6">
          <div class="mb-4 inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-nc-accent text-2xl">
            <i class="bi align-middle text-white" :class="icons.auth.smile"></i>
          </div>
          <h1 class="text-2xl font-black tracking-tight text-slate-900 dark:text-white">Face sign-in</h1>
          <p class="mt-2 text-[11px] font-medium leading-relaxed text-slate-500 dark:text-slate-400">
            Add a numeric face signature to your account so you can sign in without typing a password.
          </p>
        </div>

        <!-- Privacy / consent -->
        <div class="mb-6 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-subtle,var(--color-surface))] p-4">
          <p class="text-[10px] font-black uppercase tracking-widest text-slate-500 dark:text-slate-400">Privacy notice</p>
          <ul class="mt-2 space-y-1 text-[11px] font-medium leading-relaxed text-slate-500 dark:text-slate-400">
            <li>• Your camera feed is processed entirely inside your browser.</li>
            <li>• Only a 128-number face signature is sent to the server, stored encrypted.</li>
            <li>• No photo, frame or video is uploaded or kept.</li>
            <li>• You can remove your face data at any time from this page.</li>
          </ul>

          <label class="mt-4 flex cursor-pointer items-start gap-3">
            <input
              v-model="form.consent"
              type="checkbox"
              class="mt-0.5 h-4 w-4 rounded border-slate-300 text-nc-accent focus:ring-blue-500/20"
            />
            <span class="text-[11px] font-bold text-slate-600 dark:text-slate-300">
              I consent to storing an encrypted face signature on my account.
            </span>
          </label>
          <p v-if="form.errors.consent" class="mt-2 text-[11px] font-bold text-rose-500">{{ form.errors.consent }}</p>
        </div>

        <!-- Status banner -->
        <div
          v-if="statusBanner"
          class="mb-6 rounded-xl border py-3 text-center text-xs font-bold"
          :class="statusBannerClass"
        >
          {{ statusBanner }}
        </div>

        <!-- Camera -->
        <div v-if="form.consent" class="mb-6">
          <FaceCapture
            ref="captureRef"
            :script-url="scriptUrl"
            :models-url="modelsUrl"
            :descriptor-length="descriptorLength"
            :threshold="threshold"
            :label="hasProfile ? 'Start camera to update' : 'Start camera to enroll'"
            @captured="onCaptured"
            @cleared="onCaptureCleared"
          />
        </div>
        <p v-else class="mb-6 rounded-xl border border-dashed border-[var(--color-border)] py-6 text-center text-[11px] font-medium text-slate-400">
          Tick the consent box above to open the camera.
        </p>

        <div class="flex flex-wrap items-center gap-3">
          <button
            type="button"
            :disabled="!form.descriptor || form.processing"
            class="rounded-xl bg-nc-accent px-6 py-3 text-[11px] font-black uppercase tracking-widest text-white transition-colors hover:bg-nc-accent-hover disabled:cursor-not-allowed disabled:opacity-50"
            @click="save"
          >
            {{ form.processing ? 'Saving…' : (hasProfile ? 'Update face profile' : 'Save face profile') }}
          </button>

          <button
            v-if="hasProfile"
            type="button"
            class="rounded-xl border border-rose-200 px-6 py-3 text-[11px] font-black uppercase tracking-widest text-rose-500 transition-colors hover:bg-rose-500 hover:text-white dark:border-rose-500/30"
            @click="showRemove = true"
          >
            Remove face sign-in
          </button>
        </div>
      </div>
    </div>

    <ConfirmDialog
      v-model="showRemove"
      variant="danger"
      title="Remove face sign-in?"
      message="Your stored face signature will be deleted. You can enroll again later."
      confirm-label="Remove"
      :processing="removing"
      @confirm="removeFace"
    />
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { Link, router, useForm, usePage } from '@inertiajs/vue3'
import FaceCapture from '@/Components/FaceCapture.vue'
import ConfirmDialog from '@/Components/ConfirmDialog.vue'
import { icons } from '@/config/icons'

defineProps({
  hasProfile: { type: Boolean, default: false },
  threshold: { type: Number, default: 0.5 },
  descriptorLength: { type: Number, default: 128 },
  scriptUrl: { type: String, required: true },
  modelsUrl: { type: String, required: true },
})

const page = usePage()
const captureRef = ref(null)
const showRemove = ref(false)
const removing = ref(false)

const form = useForm({
  descriptor: null,
  consent: false,
})

const statusBanner = computed(() => {
  const flash = page.props.flash || {}
  return flash.success || flash.error || page.props.errors?.face || ''
})

const statusBannerClass = computed(() => {
  const flash = page.props.flash || {}
  if (flash.error || page.props.errors?.face) {
    return 'border-rose-200 bg-rose-50 text-rose-500'
  }
  return 'border-emerald-200 bg-emerald-50 text-emerald-700'
})

const onCaptured = (descriptor) => {
  form.descriptor = descriptor
}

const onCaptureCleared = () => {
  form.descriptor = null
}

watch(() => form.consent, (consented) => {
  if (!consented) {
    form.descriptor = null
  }
})

const save = () => {
  if (!form.descriptor) return

  form.post(route('face.enroll'), {
    preserveScroll: true,
    onSuccess: () => {
      form.reset()
      captureRef.value?.reset()
    },
  })
}

const removeFace = () => {
  removing.value = true
  router.delete(route('face.remove'), {
    preserveScroll: true,
    onFinish: () => {
      removing.value = false
      showRemove.value = false
    },
  })
}
</script>
