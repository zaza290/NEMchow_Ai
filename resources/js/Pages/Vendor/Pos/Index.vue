<template>
  <VendorLayout title="POS Terminal" :store="store">
    <div class="space-y-8">
      <PageHeader :icon="icons.nav.pos" title="Point of Sale" subtitle="Walk-in sales for your store">
        <template #actions>
          <div class="rounded-xl border border-slate-200 bg-white px-5 py-3 dark:border-slate-800 dark:bg-slate-900">
            <div class="text-[10px] font-black uppercase tracking-widest text-slate-400">Sales today</div>
            <div class="mt-0.5 text-sm font-black text-slate-900 dark:text-white">{{ peso(stats.total_sales_today) }}</div>
          </div>
          <div class="rounded-xl border border-slate-200 bg-white px-5 py-3 dark:border-slate-800 dark:bg-slate-900">
            <div class="text-[10px] font-black uppercase tracking-widest text-slate-400">Orders today</div>
            <div class="mt-0.5 text-sm font-black text-slate-900 dark:text-white">{{ stats.orders_today }}</div>
          </div>
        </template>
      </PageHeader>

      <div class="grid grid-cols-1 gap-8 xl:grid-cols-3">
        <!-- Item picker -->
        <section class="xl:col-span-2">
          <div class="relative mb-6">
            <i class="bi pointer-events-none absolute left-5 top-1/2 -translate-y-1/2 text-slate-400" :class="icons.ui.search" aria-hidden="true"></i>
            <input
              v-model="search"
              type="search"
              placeholder="Search your menu…"
              class="w-full rounded-xl border border-slate-200 bg-white py-4 pl-12 pr-5 text-sm font-medium text-slate-700 outline-none transition-colors focus:border-nc-accent focus:ring-2 focus:ring-nc-focus dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100"
            />
          </div>

          <div v-if="filteredItems.length" class="grid grid-cols-1 min-[360px]:grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
            <button
              v-for="item in filteredItems"
              :key="item.id"
              type="button"
              :disabled="item.current_stock <= 0"
              class="group flex flex-col items-start gap-2 rounded-xl border border-slate-200/60 bg-white p-4 text-left transition-colors disabled:cursor-not-allowed disabled:opacity-50 enabled:hover:border-nc-accent-text active:scale-[0.98] dark:border-slate-800/60 dark:bg-slate-900"
              @click="addItem(item)"
            >
              <div class="flex h-14 w-14 items-center justify-center overflow-hidden rounded-xl bg-slate-50 text-2xl text-slate-400 dark:bg-slate-800/50">
                <img v-if="item.image" :src="imageSrc(item.image)" :alt="item.name" class="h-full w-full object-cover" />
                <i v-else class="bi" :class="icons.ui.plate" aria-hidden="true"></i>
              </div>
              <div class="min-w-0 w-full">
                <div class="truncate text-xs font-black text-slate-900 dark:text-white">{{ item.name }}</div>
                <div class="mt-1 text-[11px] font-bold text-nc-accent-text">{{ peso(item.price) }}</div>
              </div>
              <div
                class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[9px] font-black uppercase tracking-widest"
                :class="item.current_stock <= 0
                  ? 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400'
                  : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'"
              >
                <i class="bi text-[10px]" :class="item.current_stock <= 0 ? icons.ui.error : icons.nav.inventory" aria-hidden="true"></i>
                {{ item.current_stock <= 0 ? 'Out of stock' : `${item.current_stock} in stock` }}
              </div>
            </button>
          </div>

          <EmptyState
            v-else
            :icon="icons.ui.plate"
            title="No sellable items"
            message="Add or re-enable items from your menu before using the POS."
          />
        </section>

        <!-- Cart -->
        <section class="xl:col-span-1">
          <div class="rounded-xl border border-slate-200/60 bg-white p-6 xl:sticky xl:top-24 dark:border-slate-800/60 dark:bg-slate-900">
            <div class="mb-5 flex items-center justify-between">
              <h2 class="flex items-center gap-2 text-sm font-black uppercase tracking-widest text-slate-500 dark:text-slate-400">
                <i class="bi" :class="icons.ui.cart" aria-hidden="true"></i>
                Current sale
              </h2>
              <button
                v-if="form.items.length"
                type="button"
                class="inline-flex items-center gap-1 text-[10px] font-black uppercase tracking-widest text-rose-500 hover:underline"
                @click="form.items = []"
              >
                <i class="bi" :class="icons.ui.trash" aria-hidden="true"></i>
                Clear
              </button>
            </div>

            <ul v-if="form.items.length" class="mb-5 max-h-72 space-y-3 overflow-y-auto custom-scrollbar">
              <li
                v-for="line in form.items"
                :key="line.menu_item_id"
                class="flex items-center gap-3 rounded-xl border border-slate-100 p-3 dark:border-slate-800"
              >
                <div class="min-w-0 flex-1">
                  <div class="truncate text-xs font-black text-slate-900 dark:text-white">{{ line.name }}</div>
                  <div class="mt-0.5 text-[10px] font-medium text-slate-400">{{ peso(line.price) }} each</div>
                </div>

                <div class="flex items-center gap-2">
                  <button
                    type="button"
                    class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-600 active:scale-90 dark:bg-slate-800 dark:text-slate-300"
                    :aria-label="`Decrease ${line.name}`"
                    @click="decrease(line)"
                  >
                    <i class="bi" :class="icons.ui.minus" aria-hidden="true"></i>
                  </button>
                  <span class="w-6 text-center text-sm font-black text-slate-900 dark:text-white">{{ line.quantity }}</span>
                  <button
                    type="button"
                    class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-600 active:scale-90 disabled:opacity-40 dark:bg-slate-800 dark:text-slate-300"
                    :disabled="line.quantity >= line.stock"
                    :aria-label="`Increase ${line.name}`"
                    @click="increase(line)"
                  >
                    <i class="bi" :class="icons.ui.plus" aria-hidden="true"></i>
                  </button>
                </div>

                <div class="w-16 shrink-0 text-right text-xs font-black text-slate-900 dark:text-white">
                  {{ peso(line.price * line.quantity) }}
                </div>
              </li>
            </ul>

            <p v-else class="mb-5 flex flex-col items-center gap-2 rounded-xl border border-dashed border-slate-200 py-10 text-center text-[11px] font-bold uppercase tracking-widest text-slate-400 dark:border-slate-800">
              <i class="bi text-2xl" :class="icons.ui.cart" aria-hidden="true"></i>
              Tap items to start a sale
            </p>

            <div class="space-y-4">
              <div>
                <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Customer name</label>
                <input
                  v-model="form.customer_name"
                  type="text"
                  required
                  maxlength="255"
                  placeholder="Enter customer's name"
                  class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-medium text-slate-800 outline-none focus:border-nc-accent focus:ring-2 focus:ring-nc-focus dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-100"
                />
                <p v-if="form.errors.customer_name" class="mt-2 text-[11px] font-bold text-rose-500">{{ form.errors.customer_name }}</p>
              </div>

              <div>
                <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Payment method</label>
                <p
                  v-if="!page.props.paymentAvailability?.online_enabled"
                  class="mb-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] font-semibold text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-200"
                >
                  Online GCash and Maya payments are temporarily unavailable. Cash sales remain available.
                </p>
                <div class="grid grid-cols-2 gap-3">
                  <button
                    v-for="type in paymentTypes"
                    :key="type.key"
                    type="button"
                    class="flex items-center justify-center gap-2 rounded-xl border px-4 py-3 text-xs font-black uppercase tracking-widest transition-colors active:scale-[0.98]"
                    :class="form.payment_method === type.key
                      ? 'border-nc-accent bg-nc-accent text-white'
                      : 'border-slate-200 bg-slate-50 text-slate-600 hover:border-nc-accent dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-300'"
                    @click="selectPayment(type.key)"
                  >
                    <i class="bi text-base" :class="type.icon" aria-hidden="true"></i>
                    {{ type.short || type.label }}
                  </button>
                </div>
                <p v-if="form.errors.payment_method" class="mt-2 text-[11px] font-bold text-rose-500">{{ form.errors.payment_method }}</p>
              </div>

              <div v-if="isCash">
                <label class="mb-2 block text-[10px] font-black uppercase tracking-widest text-slate-400">Cash tendered</label>
                <input
                  v-model="form.amount_tendered"
                  type="number"
                  min="0"
                  step="0.01"
                  inputmode="decimal"
                  placeholder="0.00"
                  class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-medium text-slate-800 outline-none focus:border-nc-accent focus:ring-2 focus:ring-nc-focus dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-100"
                />
                <div v-if="change !== null" class="mt-2 flex items-center justify-between text-xs font-black">
                  <span class="uppercase tracking-widest text-slate-400">Change</span>
                  <span :class="change < 0 ? 'text-rose-500' : 'text-emerald-600'">{{ peso(change) }}</span>
                </div>
              </div>
            </div>

            <p v-if="isWalletPayment" class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] font-semibold leading-relaxed text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-200">
              The customer will complete {{ selectedWalletLabel }} on PayMongo. A receipt is issued only after the payment is confirmed.
            </p>

            <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-5 dark:border-slate-800">
              <span class="text-[10px] font-black uppercase tracking-widest text-slate-400">Total</span>
              <span class="text-2xl font-black tracking-tighter text-slate-900 dark:text-white">{{ peso(total) }}</span>
            </div>

            <p v-if="form.errors.items || form.errors.pos" class="mt-3 flex items-start gap-2 rounded-xl bg-rose-50 px-4 py-3 text-[11px] font-bold text-rose-600 dark:bg-rose-500/10 dark:text-rose-400">
              <i class="bi mt-0.5 shrink-0" :class="icons.ui.error" aria-hidden="true"></i>
              <span>{{ form.errors.items || form.errors.pos }}</span>
            </p>

            <button
              type="button"
              :disabled="!form.items.length || form.processing"
              class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl bg-nc-accent py-4 text-[11px] font-black uppercase tracking-[0.2em] text-white transition-opacity hover:bg-nc-accent-hover active:scale-[0.98] disabled:opacity-40"
              @click="submit"
            >
              <i v-if="form.processing" class="bi bi-arrow-repeat animate-spin" aria-hidden="true"></i>
              <i v-else class="bi" :class="icons.stats.sales" aria-hidden="true"></i>
              {{ form.processing ? 'Processing…' : isWalletPayment ? `Continue to ${selectedWalletLabel} · ${peso(total)}` : `Complete sale · ${peso(total)}` }}
            </button>
          </div>
        </section>
      </div>

      <!-- Recent walk-in sales -->
      <section>
        <h2 class="mb-4 text-base font-black tracking-tight text-slate-900 dark:text-white">Recent walk-in sales</h2>
        <DataTable :columns="columns" :rows="recent_walk_in" :loading="form.processing">
          <template #cell-order_number="{ row }">
            <span class="font-black text-slate-900 dark:text-white">#{{ row.order_number }}</span>
          </template>
          <template #cell-items="{ row }">
            <span class="text-slate-500">{{ (row.order_items || []).length }} item(s)</span>
          </template>
          <template #cell-total_amount="{ row }">
            <span class="font-black text-slate-900 dark:text-white">{{ peso(row.total_amount) }}</span>
          </template>
          <template #cell-payment_status="{ row }">
            <StatusBadge :status="row.payment_status" kind="payment" />
          </template>
          <template #cell-actions="{ row }">
            <Link
              v-if="row.receipt_number && row.payment_status === 'paid'"
              :href="route('vendor.pos.receipt', row.id)"
              class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-2 text-[10px] font-black uppercase tracking-widest text-slate-500 transition-colors hover:border-nc-accent-text hover:text-nc-accent-text dark:border-slate-800 dark:text-slate-400"
            >
              <i class="bi" :class="icons.ui.print" aria-hidden="true"></i>
              Receipt
            </Link>
          </template>
          <template #empty>
            <EmptyState :icon="icons.nav.pos" title="No walk-in sales yet" message="Sales you ring up at the POS will appear here." />
          </template>
        </DataTable>
      </section>
    </div>
  </VendorLayout>
</template>

<script setup>
import { computed, ref } from 'vue'
import { Link, useForm, usePage } from '@inertiajs/vue3'
import VendorLayout from '@/Layouts/VendorLayout.vue'
import PageHeader from '@/Components/PageHeader.vue'
import DataTable from '@/Components/DataTable.vue'
import EmptyState from '@/Components/EmptyState.vue'
import StatusBadge from '@/Components/StatusBadge.vue'
import { icons } from '@/config/icons'
import { useStorageUrl } from '@/Composables/useStorageUrl'

const { storageUrl } = useStorageUrl()

const props = defineProps({
  store: { type: Object, default: () => ({}) },
  menuItems: { type: Array, default: () => [] },
  recent_walk_in: { type: Array, default: () => [] },
  stats: { type: Object, default: () => ({}) },
})

const page = usePage()
const paymentTypes = computed(() => page.props.paymentTypes || [])
const search = ref('')

const form = useForm({
  customer_name: '',
  payment_method: 'cod',
  amount_tendered: '',
  items: [],
})

const columns = [
  { key: 'order_number', label: 'Order' },
  { key: 'items', label: 'Items' },
  { key: 'total_amount', label: 'Total', align: 'right' },
  { key: 'payment_status', label: 'Payment', align: 'right' },
  { key: 'actions', label: '', align: 'right' },
]

const filteredItems = computed(() => {
  const term = search.value.trim().toLowerCase()
  if (!term) return props.menuItems
  return props.menuItems.filter((item) => item.name.toLowerCase().includes(term))
})

const total = computed(() => form.items.reduce((sum, line) => sum + line.price * line.quantity, 0))

// Counter cash uses the `cod` method; tendered/change only apply there.
const isCash = computed(() => form.payment_method === 'cod')
const isWalletPayment = computed(() => ['gcash', 'paymaya'].includes(form.payment_method))
const selectedWalletLabel = computed(() =>
  paymentTypes.value.find((type) => type.key === form.payment_method)?.label || 'wallet'
)

const change = computed(() => {
  if (!isCash.value || form.amount_tendered === '' || form.amount_tendered === null) return null
  return Number(form.amount_tendered) - total.value
})

const selectPayment = (method) => {
  form.payment_method = method
  if (method !== 'cod') form.amount_tendered = ''
}

const addItem = (item) => {
  const existing = form.items.find((line) => line.menu_item_id === item.id)

  if (existing) {
    increase(existing)
    return
  }

  form.items.push({
    menu_item_id: item.id,
    name: item.name,
    price: Number(item.price),
    stock: item.current_stock,
    quantity: 1,
  })
}

const increase = (line) => {
  if (line.quantity < line.stock) line.quantity += 1
}

const decrease = (line) => {
  line.quantity -= 1
  if (line.quantity <= 0) {
    form.items = form.items.filter((l) => l.menu_item_id !== line.menu_item_id)
  }
}

const submit = () => {
  form.transform((data) => ({
    ...data,
    amount_tendered: isCash.value && data.amount_tendered !== '' ? data.amount_tendered : null,
    items: data.items.map((line) => ({ menu_item_id: line.menu_item_id, quantity: line.quantity })),
  })).post(route('vendor.pos.store'), {
    preserveScroll: true,
    onSuccess: () => {
      // Clear the cart manually: `form.items` is mutated in place, so
      // `form.reset()` would only restore the same (already-mutated) array.
      form.items = []
      form.customer_name = ''
      form.amount_tendered = ''
    },
  })
}

const imageSrc = (path) => storageUrl(path)

const peso = (value) =>
  '₱' + Number(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
</script>
