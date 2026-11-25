<template>
  <VendorLayout title="Store Settings" :store="store">
    <div class="space-y-8">
      <PageHeader :icon="icons.nav.settings" title="Store settings" subtitle="How customers see your store">
        <template #actions>
          <a
            :href="route('stores.show', store.slug)"
            target="_blank"
            class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-[10px] font-black uppercase tracking-widest text-slate-500 transition-colors hover:border-nc-accent-text hover:text-nc-accent-text dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400"
          >
            <i class="bi" :class="icons.ui.external" aria-hidden="true"></i> View public page
          </a>
        </template>
      </PageHeader>

      <div class="grid grid-cols-1 gap-8 xl:grid-cols-3">
        <form class="space-y-6 xl:col-span-2" @submit.prevent="submit">
          <div class="rounded-xl border border-slate-200/60 bg-white p-6 dark:border-slate-800/60 dark:bg-slate-900">
            <h2 class="mb-5 text-sm font-black uppercase tracking-widest text-slate-500 dark:text-slate-400">Store details</h2>

            <div class="space-y-5">
              <div>
                <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Store name</label>
                <input v-model="form.name" type="text" class="field" />
                <p v-if="form.errors.name" class="mt-2 text-[11px] font-bold text-rose-500">{{ form.errors.name }}</p>
              </div>

              <div>
                <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Description</label>
                <textarea v-model="form.description" rows="4" class="field" placeholder="Tell customers what you sell…"></textarea>
              </div>

              <div>
                <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Opening hours</label>
                <input v-model="form.opening_hours" type="text" class="field" placeholder="e.g. Mon–Sat, 7:00 AM – 6:00 PM" />
                <p v-if="form.errors.opening_hours" class="mt-2 text-[11px] font-bold text-rose-500">{{ form.errors.opening_hours }}</p>
              </div>

              <div>
                <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Store photo</label>
                <input
                  ref="fileInput"
                  type="file"
                  accept="image/*"
                  class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs font-medium text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-nc-accent-soft file:px-3 file:py-1.5 file:text-[10px] file:font-black file:uppercase file:tracking-widest file:text-nc-accent-text dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-300"
                  @change="onFileChange"
                />
                <p v-if="form.errors.image" class="mt-2 text-[11px] font-bold text-rose-500">{{ form.errors.image }}</p>
              </div>

              <label class="flex items-center justify-between gap-4 rounded-xl border border-slate-100 p-4 dark:border-slate-800">
                <span>
                  <span class="block text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400">Store is open</span>
                  <span class="mt-1 block text-[11px] font-medium text-slate-400">Turn this off to stop accepting orders.</span>
                </span>
                <input v-model="form.is_open" type="checkbox" class="h-5 w-5 rounded border-slate-300 text-nc-accent focus:ring-nc-focus" />
              </label>
            </div>
          </div>

          <button
            type="submit"
            :disabled="form.processing"
            class="rounded-xl bg-nc-accent px-8 py-4 text-[11px] font-black uppercase tracking-[0.2em] text-white transition-opacity hover:opacity-90 active:scale-[0.98] disabled:opacity-50"
          >
            {{ form.processing ? 'Saving…' : 'Save store profile' }}
          </button>
        </form>

        <aside class="space-y-6">
          <div class="overflow-hidden rounded-xl border border-slate-200/60 bg-white dark:border-slate-800/60 dark:bg-slate-900">
            <div class="h-40 w-full bg-slate-50 dark:bg-slate-800/50">
              <img v-if="preview" :src="preview" alt="Store preview" class="h-full w-full object-cover" />
              <div v-else class="flex h-full items-center justify-center text-4xl text-nc-accent-text" aria-hidden="true">
                <i class="bi" :class="icons.ui.store" aria-hidden="true"></i>
              </div>
            </div>
            <div class="p-5">
              <div class="text-sm font-black text-slate-900 dark:text-white">{{ form.name || store.name }}</div>
              <div class="mt-1 flex items-center gap-1.5 text-[10px] font-black uppercase tracking-widest" :class="form.is_open ? 'text-emerald-600' : 'text-slate-400'">
                <i class="bi bi-circle-fill text-[6px]" aria-hidden="true"></i>
                {{ form.is_open ? 'Open now' : 'Closed' }}
              </div>
              <p class="mt-3 line-clamp-3 text-[11px] font-medium text-slate-400">
                {{ form.description || 'No description yet.' }}
              </p>
              <div v-if="form.opening_hours" class="mt-3 flex items-center gap-1.5 text-[11px] font-bold text-slate-500 dark:text-slate-400">
                <i class="bi" :class="icons.ui.clock" aria-hidden="true"></i>
                {{ form.opening_hours }}
              </div>
            </div>
          </div>
        </aside>
      </div>
    </div>
  </VendorLayout>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import VendorLayout from '@/Layouts/VendorLayout.vue'
import PageHeader from '@/Components/PageHeader.vue'
import { icons } from '@/config/icons'
import { useStorageUrl } from '@/Composables/useStorageUrl'

const { storageUrl } = useStorageUrl()

const props = defineProps({
  store: { type: Object, default: () => ({}) },
})

const fileInput = ref(null)

const form = useForm({
  name: props.store.name || '',
  description: props.store.description || '',
  opening_hours: props.store.opening_hours || '',
  is_open: props.store.is_open !== false,
  image: null,
})

const preview = computed(() => {
  if (form.image) return URL.createObjectURL(form.image)
  const path = props.store.image
  if (!path) return null
  return storageUrl(path)
})

const onFileChange = (event) => {
  form.image = event.target.files?.[0] || null
}

const submit = () => {
  // PHP does not reliably parse multipart bodies sent as PATCH. Send POST
  // with Laravel method spoofing so all fields and the uploaded image arrive.
  form.transform(data => ({ ...data, _method: 'patch' })).post(route('vendor.settings.update'), {
    forceFormData: true,
    preserveScroll: true,
  })
}
</script>

<style scoped>
.field {
  @apply w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-medium text-slate-800 outline-none transition-colors focus:border-nc-accent focus:ring-2 focus:ring-nc-focus dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-100;
}
</style>
