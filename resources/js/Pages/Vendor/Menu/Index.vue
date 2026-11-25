<template>
  <VendorLayout title="Menu" :store="store">
    <div class="space-y-8">
      <PageHeader :icon="icons.ui.plate" title="Menu management" subtitle="Items, prices, photos and availability">
        <template #actions>
          <button
            type="button"
            class="rounded-xl bg-nc-accent px-5 py-3 text-[10px] font-black uppercase tracking-widest text-white transition-opacity hover:opacity-90 active:scale-95"
            @click="openCreate"
          >
            <i class="bi" :class="icons.ui.plus" aria-hidden="true"></i> New menu item
          </button>
        </template>
      </PageHeader>

      <div v-if="menuItems.length" class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3">
        <article
          v-for="item in menuItems"
          :key="item.id"
          class="flex flex-col rounded-xl border border-slate-200/60 bg-white p-5 dark:border-slate-800/60 dark:bg-slate-900"
        >
          <div class="mb-4 flex items-start gap-4">
            <div class="h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-slate-50 text-center text-2xl leading-[4rem] dark:bg-slate-800/50">
              <img v-if="item.image" :src="imageSrc(item.image)" :alt="item.name" class="h-full w-full object-cover" />
              <i v-else class="bi" :class="icons.ui.plate" aria-hidden="true"></i>
            </div>
            <div class="min-w-0 flex-1">
              <h3 class="truncate text-sm font-black text-slate-900 dark:text-white">{{ item.name }}</h3>
              <p class="mt-1 line-clamp-2 text-[11px] font-medium text-slate-400">
                {{ item.description || 'No description yet.' }}
              </p>
              <div class="mt-2 text-sm font-black text-nc-accent-text">{{ peso(item.price) }}</div>
            </div>
          </div>

          <div class="mb-4 flex flex-wrap items-center gap-2">
            <span
              class="rounded-full px-3 py-1 text-[10px] font-black uppercase tracking-widest"
              :class="item.current_stock <= 0
                ? 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400'
                : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'"
            >
              {{ item.current_stock <= 0 ? 'Out of stock' : `${item.current_stock} in stock` }}
            </span>
            <span
              class="rounded-full px-3 py-1 text-[10px] font-black uppercase tracking-widest"
              :class="item.is_available
                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400'
                : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400'"
            >
              {{ item.is_available ? 'Available' : 'Hidden' }}
            </span>
          </div>

          <div class="mt-auto flex items-center gap-2">
            <button
              type="button"
              class="flex-1 rounded-xl border border-slate-200 px-3 py-2.5 text-[10px] font-black uppercase tracking-widest text-slate-500 transition-colors hover:border-nc-accent-text hover:text-nc-accent-text dark:border-slate-800 dark:text-slate-400"
              @click="toggleAvailability(item)"
            >
              {{ item.is_available ? 'Hide' : 'Show' }}
            </button>
            <button
              type="button"
              class="flex-1 rounded-xl bg-slate-100 px-3 py-2.5 text-[10px] font-black uppercase tracking-widest text-slate-600 active:scale-95 dark:bg-slate-800 dark:text-slate-300"
              @click="openEdit(item)"
            >
              Edit
            </button>
            <button
              type="button"
              class="rounded-xl bg-rose-50 px-3 py-2.5 text-[10px] font-black uppercase tracking-widest text-rose-600 active:scale-95 dark:bg-rose-500/10 dark:text-rose-400"
              @click="askDelete(item)"
            >
              Delete
            </button>
          </div>
        </article>
      </div>

      <EmptyState
        v-else
        :icon="icons.ui.plate"
        title="Your menu is empty"
        message="Add your first item so customers can order from your store."
      >
        <template #action>
          <button
            type="button"
            class="rounded-xl bg-nc-accent px-6 py-3 text-[10px] font-black uppercase tracking-widest text-white"
            @click="openCreate"
          >
            <i class="bi" :class="icons.ui.plus" aria-hidden="true"></i> New menu item
          </button>
        </template>
      </EmptyState>
    </div>

    <!-- Create / edit modal -->
    <Modal :show="showForm" max-width="lg" @close="showForm = false">
      <div class="p-8">
        <h3 class="mb-6 text-lg font-black tracking-tight text-slate-900 dark:text-white">
          {{ editing ? 'Edit menu item' : 'New menu item' }}
        </h3>

        <form class="space-y-5" @submit.prevent="submitForm">
          <div>
            <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Name</label>
            <input v-model="form.name" type="text" class="field" placeholder="e.g. Pork Sisig" />
            <p v-if="form.errors.name" class="mt-2 text-[11px] font-bold text-rose-500">{{ form.errors.name }}</p>
          </div>

          <div>
            <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Description</label>
            <textarea v-model="form.description" rows="2" class="field" placeholder="Short description…"></textarea>
          </div>

          <div class="grid grid-cols-3 gap-4">
            <div>
              <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Price (₱)</label>
              <input v-model="form.price" type="number" min="0" step="0.01" class="field" />
              <p v-if="form.errors.price" class="mt-2 text-[11px] font-bold text-rose-500">{{ form.errors.price }}</p>
            </div>
            <div>
              <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Stock</label>
              <input v-model="form.current_stock" type="number" min="0" class="field" />
            </div>
            <div>
              <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Alert at</label>
              <input v-model="form.low_stock_threshold" type="number" min="0" class="field" />
            </div>
          </div>

          <div>
            <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Photo</label>
            <input
              ref="fileInput"
              type="file"
              accept="image/*"
              class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs font-medium text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-nc-accent-soft file:px-3 file:py-1.5 file:text-[10px] file:font-black file:uppercase file:tracking-widest file:text-nc-accent-text dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-300"
              @change="onFileChange"
            />
            <p v-if="form.errors.image" class="mt-2 text-[11px] font-bold text-rose-500">{{ form.errors.image }}</p>
          </div>

          <label class="flex items-center gap-3 text-xs font-bold text-slate-500 dark:text-slate-400">
            <input v-model="form.is_available" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-nc-accent focus:ring-nc-accent" />
            Available for ordering
          </label>

          <button
            type="submit"
            :disabled="form.processing"
            class="w-full rounded-xl bg-nc-accent py-4 text-[11px] font-black uppercase tracking-[0.2em] text-white disabled:opacity-50"
          >
            {{ form.processing ? 'Saving…' : (editing ? 'Save changes' : 'Create item') }}
          </button>
        </form>
      </div>
    </Modal>

    <ConfirmDialog
      v-model="showDelete"
      title="Delete menu item?"
      :message="`“${deleteTarget?.name}” will be removed from your menu. This cannot be undone.`"
      confirm-label="Yes, delete"
      :processing="deleteProcessing"
      @confirm="confirmDelete"
    />
  </VendorLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import VendorLayout from '@/Layouts/VendorLayout.vue'
import PageHeader from '@/Components/PageHeader.vue'
import EmptyState from '@/Components/EmptyState.vue'
import Modal from '@/Components/Modal.vue'
import ConfirmDialog from '@/Components/ConfirmDialog.vue'
import { icons } from '@/config/icons'
import { useStorageUrl } from '@/Composables/useStorageUrl'

const { storageUrl } = useStorageUrl()

defineProps({
  store: { type: Object, default: () => ({}) },
  menuItems: { type: Array, default: () => [] },
})

const showForm = ref(false)
const editing = ref(null)
const fileInput = ref(null)

const form = useForm({
  name: '',
  description: '',
  price: 0,
  current_stock: 0,
  low_stock_threshold: 5,
  is_available: true,
  image: null,
})

const emptyDefaults = () => ({
  name: '',
  description: '',
  price: 0,
  current_stock: 0,
  low_stock_threshold: 5,
  is_available: true,
  image: null,
})

const openCreate = () => {
  editing.value = null
  form.clearErrors()
  form.transform((data) => data)
  form.defaults(emptyDefaults())
  form.reset()
  if (fileInput.value) fileInput.value.value = ''
  showForm.value = true
}

const openEdit = (item) => {
  editing.value = item
  form.clearErrors()
  form.name = item.name
  form.description = item.description || ''
  form.price = item.price
  form.current_stock = item.current_stock
  form.low_stock_threshold = item.low_stock_threshold
  form.is_available = !!item.is_available
  form.image = null
  if (fileInput.value) fileInput.value.value = ''
  showForm.value = true
}

const onFileChange = (event) => {
  form.image = event.target.files?.[0] || null
}

const submitForm = () => {
  const options = {
    // PHP does not reliably parse multipart PATCH bodies; send POST with
    // Laravel's method override for edits.
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => { showForm.value = false },
  }

  if (editing.value) {
    form.transform((data) => ({ ...data, _method: 'patch' }))
      .post(route('vendor.menu.update', editing.value.id), options)
    return
  }

  form.transform((data) => data)
  form.post(route('vendor.menu.store'), options)
}

const toggleAvailability = (item) => {
  router.patch(route('vendor.menu.availability', item.id), {}, { preserveScroll: true })
}

const showDelete = ref(false)
const deleteTarget = ref(null)
const deleteProcessing = ref(false)

const askDelete = (item) => {
  deleteTarget.value = item
  showDelete.value = true
}

const confirmDelete = () => {
  deleteProcessing.value = true
  router.delete(route('vendor.menu.destroy', deleteTarget.value.id), {
    preserveScroll: true,
    onFinish: () => { deleteProcessing.value = false },
    onSuccess: () => { showDelete.value = false },
  })
}

const imageSrc = (path) => storageUrl(path)

const peso = (value) =>
  '₱' + Number(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
</script>

<style scoped>
.field {
  @apply w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-medium text-slate-800 outline-none transition-colors focus:border-nc-accent focus:ring-2 focus:ring-nc-accent dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-100;
}
</style>
