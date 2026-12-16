<template>
  <AppLayout title="Your Cart">
    <div class="customer-cart-page max-w-5xl mx-auto space-y-6 pb-8">
      <div class="flex items-center justify-between gap-4">
        <div>
          <p class="text-xs font-black uppercase tracking-[0.2em] text-blue-600 dark:text-blue-400">
            NEMChow AI
          </p>
          <h1 class="text-2xl md:text-3xl font-black text-slate-900 dark:text-white">
            Your Cart
          </h1>
          <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Review the items you have added.
          </p>
        </div>

        <Link
          :href="route('stores.index')"
          class="shrink-0 px-4 py-3 rounded-xl bg-blue-600 text-white text-xs font-black"
        >
          Browse Stores
        </Link>
      </div>

      <div class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 p-5 md:p-7">
        <div class="flex items-center justify-between gap-3 mb-5">
          <div>
            <h2 class="font-black text-slate-900 dark:text-white">Cart Items</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
              {{ totalItems }} item(s) in your cart
            </p>
          </div>

          <button
            v-if="cart.length"
            @click="clearCart"
            class="text-xs font-bold text-rose-500 hover:text-rose-600"
          >
            Clear Cart
          </button>
        </div>

        <div v-if="cart.length === 0" class="py-12 text-center">
          <div class="text-5xl mb-4">🛒</div>
          <h3 class="font-black text-lg text-slate-900 dark:text-white">
            Your cart is empty
          </h3>
          <p class="text-sm text-slate-500 dark:text-slate-400 mt-2">
            Visit a store and add some menu items.
          </p>
          <Link
            :href="route('stores.index')"
            class="inline-flex mt-5 px-5 py-3 rounded-xl bg-blue-600 text-white text-sm font-black"
          >
            Explore Stores
          </Link>
        </div>

        <div v-else class="space-y-7">
          <section
            v-for="group in itemsGroupedByStore"
            :key="group.store_id"
            class="cart-store-group"
          >
            <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-200 dark:border-slate-700">
              <div class="min-w-0">
                <h3 class="font-black text-slate-900 dark:text-white truncate">
                  {{ group.store_name || 'Store' }}
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                  {{ group.items.length }} menu item(s)
                </p>
              </div>

              <Link
                v-if="group.store_slug"
                :href="route('stores.show', group.store_slug)"
                class="text-xs font-bold text-blue-600 dark:text-blue-400 shrink-0"
              >
                Visit Store
              </Link>
            </div>

            <div class="divide-y divide-slate-100 dark:divide-slate-700">
              <div
                v-for="item in group.items"
                :key="item.id"
                class="py-4 flex items-center justify-between gap-3"
              >
                <div class="min-w-0 flex-1">
                  <h4 class="font-bold text-sm text-slate-900 dark:text-white truncate">
                    {{ item.name }}
                  </h4>
                  <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    ₱{{ Number(item.price).toFixed(2) }} each
                  </p>
                  <p
                    v-if="item.current_stock !== undefined && item.quantity > item.current_stock"
                    class="text-xs text-rose-500 mt-1"
                  >
                    Quantity exceeds current stock.
                  </p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                  <button
                    @click="updateQuantity(item.id, -1)"
                    class="cart-quantity-button"
                    aria-label="Decrease quantity"
                  >
                    −
                  </button>

                  <span class="w-5 text-center text-sm font-black text-slate-900 dark:text-white">
                    {{ item.quantity }}
                  </span>

                  <button
                    @click="updateQuantity(item.id, 1)"
                    :disabled="item.quantity >= item.current_stock"
                    class="cart-quantity-button cart-quantity-increase"
                    aria-label="Increase quantity"
                  >
                    +
                  </button>
                </div>

                <div class="w-24 text-right shrink-0">
                  <p class="font-black text-sm text-slate-900 dark:text-white">
                    ₱{{ (Number(item.price) * Number(item.quantity)).toFixed(2) }}
                  </p>
                  <button
                    @click="removeFromCart(item.id)"
                    class="text-[11px] font-bold text-rose-500 mt-1"
                  >
                    Remove
                  </button>
                </div>
              </div>
            </div>
          </section>

          <div class="border-t border-slate-200 dark:border-slate-700 pt-5 flex items-center justify-between gap-4">
            <span class="text-sm font-black text-slate-500 dark:text-slate-400">
              Cart Total
            </span>
            <span class="text-2xl font-black text-blue-600 dark:text-blue-400">
              ₱{{ Number(total).toFixed(2) }}
            </span>
          </div>

          <p class="text-xs text-slate-500 dark:text-slate-400">
            Review your items and enter delivery details to continue to payment.
          </p>

          <form class="space-y-4 border-t border-slate-200 pt-5 dark:border-slate-700" @submit.prevent="placeOrder">
            <h3 class="font-black text-slate-900 dark:text-white">Checkout details</h3>
            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300">
              Delivery address
              <textarea v-model="form.delivery_address" required rows="2" class="mt-1 w-full rounded-xl border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-400 dark:border-slate-600 dark:bg-slate-900 dark:text-white dark:placeholder:text-slate-500" placeholder="Where should we deliver?" />
              <span v-if="form.errors.delivery_address" class="text-rose-500">{{ form.errors.delivery_address }}</span>
            </label>
            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300">
              Contact phone
              <input v-model="form.contact_phone" required type="tel" class="mt-1 w-full rounded-xl border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-400 dark:border-slate-600 dark:bg-slate-900 dark:text-white dark:placeholder:text-slate-500" placeholder="09XXXXXXXXX" />
              <span v-if="form.errors.contact_phone" class="text-rose-500">{{ form.errors.contact_phone }}</span>
            </label>
            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300">
              Notes (optional)
              <textarea v-model="form.notes" rows="2" class="mt-1 w-full rounded-xl border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-white" />
            </label>
            <p v-if="form.errors.error || form.errors.payment_method" class="text-sm font-bold text-rose-500">
              {{ form.errors.error || form.errors.payment_method }}
            </p>
            <button
              v-for="type in paymentTypes"
              :key="type.key"
              type="submit"
              :disabled="form.processing || !cart.length || !form.delivery_address || !form.contact_phone"
              class="w-full rounded-xl bg-blue-600 px-5 py-4 text-sm font-black text-white disabled:cursor-not-allowed disabled:opacity-50"
              @click="selectedPayment = type.key"
            >
              {{ type.settles_instantly ? `Place order · ${type.label}` : `Pay with ${type.label}` }}
            </button>
          </form>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import { Link } from '@inertiajs/vue3'
import { useForm, usePage } from '@inertiajs/vue3'
import { ref, computed } from 'vue'
import { useCart } from '@/Composables/useCart'

const {
  cart,
  removeFromCart,
  updateQuantity,
  clearCart,
  total,
  totalItems,
  itemsGroupedByStore,
} = useCart()

const page = usePage()
const newCheckoutToken = () => crypto.randomUUID()
const form = useForm({
  checkout_token: newCheckoutToken(),
  items: [],
  payment_method: '',
  delivery_address: '',
  contact_phone: '',
  reference_number: '',
  proof_image: null,
  notes: '',
})
const selectedPayment = ref('')
const paymentTypes = computed(() => page.props.paymentTypes || [])

const placeOrder = () => {
  if (!selectedPayment.value || form.processing || !cart.value.length) return
  form.payment_method = selectedPayment.value
  form.items = cart.value.map((item) => ({ menu_item_id: item.id, quantity: item.quantity }))
  form.post(route('orders.store'), {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      clearCart()
      form.checkout_token = newCheckoutToken()
    },
  })
}
</script>

<style scoped>
.cart-quantity-button {
  width: 32px;
  height: 32px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 10px;
  background: #f1f5f9;
  color: #0f172a;
  font-weight: 900;
}

.cart-quantity-button:disabled {
  opacity: 0.35;
  cursor: not-allowed;
}

.cart-quantity-increase {
  background: #2563eb;
  color: white;
}

:global(html.dark) .cart-quantity-button:not(.cart-quantity-increase) {
  background: #17365f;
  color: #e5edf9;
}
</style>
