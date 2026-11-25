<template>
  <div class="receipt-page min-h-screen bg-slate-50 py-8">
    <div class="receipt-container mx-auto w-full max-w-[320px] bg-white p-4 font-mono text-slate-900">
      <!-- Header -->
      <header class="text-center space-y-2 pb-4 border-b border-dashed border-slate-400">
        <h1 class="text-2xl font-black tracking-tighter text-[var(--color-primary)]">NEMChow AI</h1>
        <p class="text-xs font-bold">North Eastern Mindanao State University</p>
        <p class="text-xs">{{ order.store?.name }}</p>
      </header>

      <!-- Meta -->
      <section class="py-4 border-b border-dashed border-slate-400 space-y-1">
        <div class="flex justify-between text-xs">
          <span class="font-bold">Receipt #</span>
          <span>{{ receiptNo }}</span>
        </div>
        <div v-if="order.order_number" class="flex justify-between text-xs">
          <span class="font-bold">Order #</span>
          <span>{{ order.order_number }}</span>
        </div>
        <div class="flex justify-between text-xs">
          <span class="font-bold">Date</span>
          <span>{{ dateTime }}</span>
        </div>
        <div class="flex justify-between text-xs">
          <span class="font-bold">Cashier</span>
          <span>{{ order.cashier?.name || 'Vendor' }}</span>
        </div>
        <div class="flex justify-between text-xs">
          <span class="font-bold">Customer</span>
          <span>{{ order.customer_name || order.user?.name || 'Walk-in' }}</span>
        </div>
        <div class="flex justify-between text-xs">
          <span class="font-bold">Type</span>
          <span class="uppercase">{{ orderType }}</span>
        </div>
      </section>

      <!-- Items -->
      <section class="py-4 border-b border-dashed border-slate-400">
        <div class="grid grid-cols-12 text-[10px] font-bold mb-2">
          <div class="col-span-6">ITEM</div>
          <div class="col-span-2 text-center">QTY</div>
          <div class="col-span-2 text-right">PRICE</div>
          <div class="col-span-2 text-right">AMT</div>
        </div>
        <div v-for="item in order.order_items" :key="item.id" class="grid grid-cols-12 text-xs mb-1">
          <div class="col-span-6 truncate">{{ item.menu_item?.name || 'Item' }}</div>
          <div class="col-span-2 text-center">{{ item.quantity }}</div>
          <div class="col-span-2 text-right">{{ money(item.price) }}</div>
          <div class="col-span-2 text-right">{{ money(item.subtotal) }}</div>
        </div>
      </section>

      <!-- Totals -->
      <section class="py-4 space-y-2">
        <div class="flex justify-between items-center text-xs">
          <span class="font-bold uppercase">Subtotal</span>
          <span class="font-bold">{{ money(order.total_amount) }}</span>
        </div>
        <div class="flex justify-between items-center text-xs">
          <span class="font-bold uppercase">Discount</span>
          <span class="font-bold">{{ money(0) }}</span>
        </div>
        <div class="flex justify-between items-center text-xs">
          <span class="font-bold uppercase">Tax</span>
          <span class="font-bold">{{ money(0) }}</span>
        </div>
        <div class="flex justify-between items-center text-lg mt-2 pt-2 border-t border-slate-300 text-[var(--color-primary)]">
          <span class="font-black">TOTAL</span>
          <span class="font-black">{{ money(order.total_amount) }}</span>
        </div>
      </section>

      <!-- Payment -->
      <section class="py-4 border-t border-dashed border-slate-400 space-y-1">
        <div class="flex justify-between text-xs">
          <span class="font-bold uppercase">Payment</span>
          <span class="font-bold">{{ paymentLabel }}</span>
        </div>
        <div class="flex justify-between text-xs">
          <span class="font-bold uppercase">Payment status</span>
          <span class="uppercase">{{ order.payment_status }}</span>
        </div>
        <div v-if="order.payment?.reference_number" class="flex justify-between gap-3 text-xs">
          <span class="font-bold uppercase">Transaction ref</span>
          <span class="break-all text-right">{{ order.payment.reference_number }}</span>
        </div>
        <div v-if="tendered !== null" class="flex justify-between text-xs">
          <span class="font-bold uppercase">Cash tendered</span>
          <span>{{ money(tendered) }}</span>
        </div>
        <div v-if="change !== null" class="flex justify-between text-xs">
          <span class="font-bold uppercase">Change</span>
          <span>{{ money(change) }}</span>
        </div>
      </section>

      <!-- Footer -->
      <footer class="text-center pt-4 border-t border-dashed border-slate-400 space-y-2 text-xs">
        <p class="font-bold">Thank you for your order!</p>
        <p>This serves as your official receipt.</p>
      </footer>
    </div>

    <!-- Vendor actions: hidden when printing -->
    <div v-if="actions" class="no-print mx-auto mt-6 flex w-full max-w-[320px] flex-col gap-3">
      <button
        type="button"
        class="flex items-center justify-center gap-2 rounded-xl bg-nc-accent py-4 text-[11px] font-black uppercase tracking-[0.2em] text-white transition-opacity hover:bg-nc-accent-hover active:scale-[0.98]"
        @click="print"
      >
        <i class="bi" :class="icons.ui.print" aria-hidden="true"></i>
        Print receipt
      </button>

      <div class="grid grid-cols-2 gap-3">
        <button
          type="button"
          class="flex items-center justify-center gap-2 rounded-xl border border-nc-accent-text py-3 text-[10px] font-black uppercase tracking-widest text-nc-accent-text transition-colors hover:bg-nc-accent-soft active:scale-[0.98]"
          @click="newSale"
        >
          <i class="bi" :class="icons.ui.plus" aria-hidden="true"></i>
          New sale
        </button>
        <button
          type="button"
          class="flex items-center justify-center gap-2 rounded-xl border border-slate-300 py-3 text-[10px] font-black uppercase tracking-widest text-slate-500 transition-colors hover:bg-slate-100 active:scale-[0.98]"
          @click="backToPos"
        >
          <i class="bi" :class="icons.nav.pos" aria-hidden="true"></i>
          Back to POS
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { icons } from '@/config/icons'

const props = defineProps({
  order: {
    type: Object,
    required: true,
  },
  // Vendor POS receipts show Print / New Sale / Back to POS buttons.
  actions: {
    type: Boolean,
    default: false,
  },
  // The customer receipt auto-prints on load; the vendor receipt opens with a
  // Print button instead so the cashier stays in control.
  autoPrint: {
    type: Boolean,
    default: true,
  },
})

const page = usePage()
const paymentTypes = computed(() => page.props.paymentTypes || [])

const money = (value) => '₱' + Number(value || 0).toFixed(2)

// Walk-in receipts get a per-store sequential number; online orders fall back
// to their existing order number.
const receiptNo = computed(() => {
  const number = props.order.receipt_number
  return number ? String(number).padStart(6, '0') : (props.order.order_number || '—')
})

const dateTime = computed(() =>
  new Date(props.order.created_at).toLocaleString('en-PH', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
)

const orderType = computed(() => (props.order.order_type || 'walk_in').replace('_', ' '))

// Counter sales use the `cod` method, which means "cash" at the counter (it is
// "Cash on Delivery" for online orders, so only relabel walk-in sales).
const paymentLabel = computed(() => {
  const method = props.order.payment_method

  if (props.order.order_type === 'walk_in' && method === 'cod') {
    return 'CASH'
  }

  const type = paymentTypes.value.find((entry) => entry.key === method)
  return (type?.short || type?.label || method || '').toUpperCase()
})

const tendered = computed(() => {
  const value = props.order.payment?.amount_tendered
  return value === null || value === undefined || value === '' ? null : Number(value)
})

const change = computed(() => {
  const value = props.order.payment?.change_due
  return value === null || value === undefined || value === '' ? null : Number(value)
})

const print = () => window.print()
const newSale = () => router.visit(route('vendor.pos.index'))
const backToPos = () => router.visit(route('vendor.pos.index'))

// Automatically trigger the print dialog for the customer receipt.
onMounted(() => {
  if (props.autoPrint) {
    window.print()
  }
})
</script>

<style>
@media print {
  @page {
    margin: 5mm;
  }

  html, body {
    margin: 0;
    padding: 0;
    background: #fff;
  }

  /* Hide the on-screen action buttons. */
  .no-print {
    display: none !important;
  }

  .receipt-page {
    min-height: 0 !important;
    padding: 0 !important;
    background: #fff !important;
  }

  /* Narrow thermal paper (58mm/80mm roll). */
  .receipt-container {
    width: 80mm;
    max-width: 80mm;
    margin: 0;
    padding: 0;
    border: none;
    box-shadow: none;
  }
}
</style>
