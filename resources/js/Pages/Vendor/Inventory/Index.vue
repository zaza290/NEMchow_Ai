<template>
  <VendorLayout title="Inventory" :store="store">
    <div class="space-y-8">
      <PageHeader :icon="icons.nav.inventory" title="Inventory" subtitle="Stock levels and stock movements">
        <template #actions>
          <button
            type="button"
            class="rounded-xl bg-nc-accent px-5 py-3 text-[10px] font-black uppercase tracking-widest text-white transition-opacity hover:opacity-90 active:scale-95"
            @click="openCreate"
          >
            <i class="bi" :class="icons.ui.plus" aria-hidden="true"></i> Add item
          </button>
        </template>
      </PageHeader>

      <section class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Total Items" :value="summary.total_items" :icon="icons.stats.totalItems" tone="blue" />
        <StatCard label="In Stock" :value="summary.in_stock" :icon="icons.stats.inStock" tone="emerald" />
        <StatCard label="Low Stock" :value="summary.low_stock" :icon="icons.stats.lowStock" tone="amber" hint="At or below threshold" />
        <StatCard label="Stock Value" :value="peso(summary.stock_value)" :icon="icons.stats.stockValue" tone="indigo" />
      </section>

      <DataTable :columns="columns" :rows="items" :loading="false">
        <template #cell-name="{ row }">
          <div class="flex items-center gap-3">
            <div class="h-10 w-10 shrink-0 overflow-hidden rounded-xl bg-slate-50 text-center text-lg leading-10 dark:bg-slate-800/50">
              <img v-if="row.image" :src="imageSrc(row.image)" :alt="row.name" class="h-full w-full object-cover" />
              <i v-else class="bi" :class="icons.ui.plate" aria-hidden="true"></i>
            </div>
            <div class="min-w-0">
              <div class="truncate font-black text-slate-900 dark:text-white">{{ row.name }}</div>
              <div class="mt-0.5 text-[10px] font-medium text-slate-400">
                Warning at {{ row.low_stock_threshold }} · {{ peso(row.price) }}
              </div>
            </div>
          </div>
        </template>

        <template #cell-current_stock="{ row }">
          <span class="rounded-full px-3 py-1 text-[10px] font-black uppercase tracking-widest" :class="stockClass(row)">
            {{ row.current_stock <= 0 ? 'Out of stock' : `${row.current_stock} units` }}
          </span>
        </template>

        <template #cell-is_available="{ row }">
          <span
            class="text-[10px] font-black uppercase tracking-widest"
            :class="row.is_available ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400'"
          >
            {{ row.is_available ? 'Sellable' : 'Hidden' }}
          </span>
        </template>

        <template #cell-actions="{ row }">
          <div class="flex items-center justify-end gap-2">
            <button type="button" class="rounded-lg bg-emerald-50 px-3 py-2 text-[10px] font-black uppercase tracking-widest text-emerald-700 active:scale-95 dark:bg-emerald-500/10 dark:text-emerald-400" @click="openAdjust(row, 'in')">
              Stock in
            </button>
            <button type="button" class="rounded-lg bg-amber-50 px-3 py-2 text-[10px] font-black uppercase tracking-widest text-amber-700 active:scale-95 dark:bg-amber-500/10 dark:text-amber-400" @click="openAdjust(row, 'out')">
              Stock out
            </button>
            <button type="button" class="rounded-lg bg-slate-100 px-3 py-2 text-[10px] font-black uppercase tracking-widest text-slate-600 active:scale-95 dark:bg-slate-800 dark:text-slate-300" @click="openEdit(row)">
              Edit
            </button>
            <button type="button" class="rounded-lg bg-rose-50 px-3 py-2 text-[10px] font-black uppercase tracking-widest text-rose-600 active:scale-95 dark:bg-rose-500/10 dark:text-rose-400" @click="askDelete(row)">
              Delete
            </button>
          </div>
        </template>

        <template #empty>
          <EmptyState :icon="icons.nav.inventory" title="No inventory items" message="Add your first item to start tracking stock." />
        </template>
      </DataTable>

      <section class="rounded-xl border border-slate-200/60 bg-white p-6 dark:border-slate-800/60 dark:bg-slate-900">
        <h2 class="mb-4 text-base font-black tracking-tight text-slate-900 dark:text-white">Recent stock records</h2>
        <div v-if="stock_history.length" class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead>
              <tr class="border-b border-slate-100 text-[10px] font-black uppercase tracking-widest text-slate-400 dark:border-slate-800">
                <th class="pb-3">Product</th>
                <th class="pb-3">Added</th>
                <th class="pb-3">Previous</th>
                <th class="pb-3">New</th>
                <th class="pb-3">Vendor</th>
                <th class="pb-3">Date and time</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="record in stock_history" :key="record.id" class="border-b border-slate-100 last:border-0 dark:border-slate-800">
                <td class="py-3 font-bold text-slate-700 dark:text-slate-200">{{ record.menu_item?.name || 'Unknown product' }}</td>
                <td class="py-3 text-emerald-600">{{ record.direction === 'in' ? '+' : '-' }}{{ record.quantity }}</td>
                <td class="py-3">{{ record.previous_quantity }}</td>
                <td class="py-3 font-black">{{ record.new_quantity }}</td>
                <td class="py-3">{{ record.vendor?.first_name || record.vendor?.name || 'Vendor' }}</td>
                <td class="py-3 text-slate-500">{{ formatDate(record.created_at) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <EmptyState v-else :icon="icons.nav.inventory" title="No stock records" message="Stock additions and removals will appear here." />
      </section>
    </div>

    <!-- Create / edit modal -->
    <Modal :show="showForm" max-width="md" @close="showForm = false">
      <div class="p-8">
        <h3 class="mb-6 text-lg font-black tracking-tight text-slate-900 dark:text-white">
          {{ editing ? 'Edit inventory item' : 'Add inventory item' }}
        </h3>

        <form class="space-y-5" @submit.prevent="submitForm">
          <template v-if="!editing">
            <div>
              <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Item name</label>
              <input v-model="form.name" type="text" required class="field" placeholder="e.g. Pork Sisig" />
              <p v-if="form.errors.name" class="mt-2 text-[11px] font-bold text-rose-500">{{ form.errors.name }}</p>
            </div>
            <div>
              <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Price (₱)</label>
              <input v-model="form.price" type="number" min="0" step="0.01" required class="field" />
              <p v-if="form.errors.price" class="mt-2 text-[11px] font-bold text-rose-500">{{ form.errors.price }}</p>
            </div>
          </template>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Stock</label>
              <input v-model="form.current_stock" type="number" min="0" class="field" />
            </div>
            <div>
              <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Low-stock at</label>
              <input v-model="form.low_stock_threshold" type="number" min="0" class="field" />
            </div>
          </div>

          <label v-if="editing" class="flex items-center gap-3 text-xs font-bold text-slate-500 dark:text-slate-400">
            <input v-model="form.is_available" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-nc-accent focus:ring-nc-accent" />
            Sellable on the menu
          </label>

          <button type="submit" :disabled="form.processing" class="w-full rounded-xl bg-nc-accent py-4 text-[11px] font-black uppercase tracking-[0.2em] text-white disabled:opacity-50">
            {{ form.processing ? 'Saving…' : (editing ? 'Save changes' : 'Add item') }}
          </button>
        </form>
      </div>
    </Modal>

    <!-- Stock in / out modal -->
    <Modal :show="showAdjust" max-width="sm" @close="showAdjust = false">
      <div class="p-8">
        <h3 class="mb-4 text-lg font-black tracking-tight text-slate-900 dark:text-white">
          {{ adjustDirection === 'in' ? 'Stock in' : 'Stock out' }}
        </h3>
        <p class="mb-5 text-xs font-bold text-slate-500 dark:text-slate-400">
          {{ adjustTarget?.name }} · currently
          <span class="font-black text-slate-900 dark:text-white">{{ adjustTarget?.current_stock }} units</span>
        </p>
        <form class="space-y-5" @submit.prevent="submitAdjust">
          <div>
            <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Quantity</label>
            <input v-model="adjustQuantity" type="number" min="1" step="1" required class="field" />
            <p v-if="adjustError" class="mt-2 text-[11px] font-bold text-rose-500">{{ adjustError }}</p>
          </div>
          <button type="submit" :disabled="adjustProcessing" class="w-full rounded-xl bg-nc-accent py-4 text-[11px] font-black uppercase tracking-[0.2em] text-white disabled:opacity-50">
            {{ adjustProcessing ? 'Updating…' : (adjustDirection === 'in' ? 'Add stock' : 'Remove stock') }}
          </button>
        </form>
      </div>
    </Modal>

    <ConfirmDialog
      v-model="showDelete"
      title="Delete inventory item?"
      :message="`“${deleteTarget?.name}” will be permanently removed from your menu and inventory.`"
      confirm-label="Yes, delete"
      :processing="deleteProcessing"
      @confirm="confirmDelete"
    />
  </VendorLayout>
</template>

<script setup>
import { computed, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import VendorLayout from '@/Layouts/VendorLayout.vue'
import PageHeader from '@/Components/PageHeader.vue'
import StatCard from '@/Components/StatCard.vue'
import DataTable from '@/Components/DataTable.vue'
import EmptyState from '@/Components/EmptyState.vue'
import Modal from '@/Components/Modal.vue'
import ConfirmDialog from '@/Components/ConfirmDialog.vue'
import { icons } from '@/config/icons'
import { useStorageUrl } from '@/Composables/useStorageUrl'

const { storageUrl } = useStorageUrl()

const props = defineProps({
  store: { type: Object, default: () => ({}) },
  items: { type: Array, default: () => [] },
  summary: { type: Object, default: () => ({}) },
  stock_history: { type: Array, default: () => [] },
})

const columns = [
  { key: 'name', label: 'Item' },
  { key: 'current_stock', label: 'Stock' },
  { key: 'is_available', label: 'Availability' },
  { key: 'actions', label: 'Actions', align: 'right' },
]

// -- Create / edit ----------------------------------------------------------
const showForm = ref(false)
const editing = ref(null)
const form = useForm({ name: '', price: 0, current_stock: 0, low_stock_threshold: 5, is_available: true })

const openCreate = () => {
  editing.value = null
  form.clearErrors()
  form.defaults({ name: '', price: 0, current_stock: 0, low_stock_threshold: 5, is_available: true })
  form.reset()
  showForm.value = true
}

const openEdit = (row) => {
  editing.value = row
  form.clearErrors()
  form.name = row.name
  form.price = row.price
  form.current_stock = row.current_stock
  form.low_stock_threshold = row.low_stock_threshold
  form.is_available = !!row.is_available
  showForm.value = true
}

const submitForm = () => {
  if (editing.value) {
    form.transform((data) => ({
      current_stock: data.current_stock,
      low_stock_threshold: data.low_stock_threshold,
      is_available: data.is_available,
    })).patch(route('vendor.inventory.update', editing.value.id), {
      preserveScroll: true,
      onSuccess: () => { showForm.value = false },
    })
    return
  }

  form.transform((data) => data).post(route('vendor.inventory.store'), {
    preserveScroll: true,
    onSuccess: () => { showForm.value = false },
  })
}

// -- Stock in / out --------------------------------------------------------
const showAdjust = ref(false)
const adjustTarget = ref(null)
const adjustDirection = ref('in')
const adjustQuantity = ref(1)
const adjustError = ref('')
const adjustProcessing = ref(false)

const openAdjust = (row, direction) => {
  adjustTarget.value = row
  adjustDirection.value = direction
  adjustQuantity.value = 1
  adjustError.value = ''
  showAdjust.value = true
}

const submitAdjust = () => {
  adjustError.value = ''
  adjustProcessing.value = true

  router.post(route('vendor.inventory.adjust', adjustTarget.value.id), {
    direction: adjustDirection.value,
    quantity: adjustQuantity.value,
  }, {
    preserveScroll: true,
    onFinish: () => { adjustProcessing.value = false },
    onSuccess: () => { showAdjust.value = false },
    onError: (errors) => { adjustError.value = errors.quantity || 'Could not update the stock.' },
  })
}

// -- Delete ----------------------------------------------------------------
const showDelete = ref(false)
const deleteTarget = ref(null)
const deleteProcessing = ref(false)

const askDelete = (row) => {
  deleteTarget.value = row
  showDelete.value = true
}

const confirmDelete = () => {
  deleteProcessing.value = true
  router.delete(route('vendor.inventory.destroy', deleteTarget.value.id), {
    preserveScroll: true,
    onFinish: () => { deleteProcessing.value = false },
    onSuccess: () => { showDelete.value = false },
  })
}

// -- Helpers ---------------------------------------------------------------
const stockClass = (row) => {
  if (row.current_stock <= 0) return 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400'
  if (row.current_stock <= row.low_stock_threshold) return 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400'
  return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400'
}

const imageSrc = (path) => storageUrl(path)

const peso = (value) =>
  '₱' + Number(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })

const formatDate = (date) => new Date(date).toLocaleString('en-PH', {
  dateStyle: 'medium',
  timeStyle: 'short',
})
</script>

<style scoped>
.field {
  @apply w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-medium text-slate-800 outline-none transition-colors focus:border-nc-accent focus:ring-2 focus:ring-nc-accent dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-100;
}
</style>
