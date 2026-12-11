<template>
  <AppLayout title="My Orders">
    <div class="orders-page">
      <div class="page-header">
        <div class="header-inner">
          <h1 class="page-title"><i class="bi align-middle" :class="icons.ui.cart"></i> My Orders</h1>
          <p class="page-sub">Track all your orders from NEMChow AI</p>
        </div>
      </div>

      <div class="orders-container">
        <!-- Filter Tabs -->
        <div class="filter-tabs">
          <button
            v-for="tab in tabs"
            :key="tab.value"
            @click="activeTab = tab.value"
            :class="['tab-btn', { active: activeTab === tab.value }]"
          >
            <i class="bi align-middle" :class="tab.icon"></i> {{ tab.label }}
            <span v-if="countByStatus(tab.value) > 0" class="tab-count">
              {{ countByStatus(tab.value) }}
            </span>
          </button>
        </div>

        <!-- Empty State -->
        <div v-if="filteredOrders.length === 0" class="empty-state">
          <div class="empty-icon"><i class="bi align-middle" :class="icons.ui.empty"></i></div>
          <h3>No orders yet</h3>
          <p>{{ activeTab === 'all' ? "You haven't ordered anything yet!" : `No ${activeTab} orders.` }}</p>
          <Link :href="route('stores.index')" class="browse-btn">Browse Stores <i class="bi align-middle" :class="icons.ui.arrowRight"></i></Link>
        </div>

        <!-- Orders List -->
        <div v-else class="orders-list">
          <div
            v-for="order in filteredOrders"
            :key="order.id"
            class="order-card"
          >
            <!-- Order Header -->
            <div class="order-card-header">
              <div class="order-info">
                <div class="order-number">{{ order.order_number }}</div>
                <div class="order-store"><i class="bi bi-geo-alt align-middle"></i> {{ order.store?.name }}</div>
              </div>
              <div class="order-status-group">
                <span :class="['status-badge', order.status]">
                  <i class="bi align-middle" :class="statusIcon(order.status)"></i> {{ order.status.toUpperCase() }}
                </span>
                <span :class="['pay-badge', order.payment_status]">
                  <i class="bi align-middle" :class="order.payment_status === 'paid' ? icons.ui.success : icons.ui.clock"></i>
                  {{ order.payment_status === 'paid' ? 'Paid' : 'Unpaid' }}
                </span>
              </div>
            </div>

            <!-- Order Items -->
            <div class="order-items">
              <div v-for="item in order.order_items" :key="item.id" class="order-item">
                <span class="order-item-name">{{ item.menu_item?.name }}</span>
                <span class="order-item-qty">×{{ item.quantity }}</span>
                <span class="order-item-price">₱{{ parseFloat(item.subtotal).toFixed(2) }}</span>
              </div>
            </div>

            <!-- Order Footer -->
            <div class="order-card-footer">
              <div class="order-meta">
                <span class="payment-method">
                  <i class="bi align-middle" :class="paymentIcon(order.payment_method)"></i> {{ order.payment_method.toUpperCase() }}
                </span>
                <span class="order-date">{{ formatDate(order.created_at) }}</span>
              </div>
              <div class="order-total">
                <span class="total-label">Total:</span>
                <span class="total-val">₱{{ parseFloat(order.total_amount).toFixed(2) }}</span>
              </div>
            </div>

            <!-- Actions -->
            <div class="order-actions">
              <Link :href="route('orders.show', order.id)" class="action-btn detail-btn">
                View Details
              </Link>

              <!-- Hide from Personal History -->
              <button
                @click="hideOrder(order.id)"
                class="action-btn hide-btn"
              >
                <i class="bi bi-eye-slash align-middle"></i> Hide from My History
              </button>

              <!-- Confirm Delivery Button -->
              <button
                v-if="order.status === 'ready' && order.status !== 'delivered'"
                @click="confirmDelivery(order.id)"
                class="action-btn confirm-btn"
              >
                <i class="bi align-middle" :class="icons.ui.success"></i> Confirm Received
              </button>

              <!-- Cancel Order Button -->
              <button
                v-if="order.status === 'pending'"
                @click="cancelOrder(order.id)"
                class="action-btn cancel-btn"
              >
                <i class="bi align-middle" :class="icons.ui.error"></i> Cancel Order
              </button>

              <!-- Rate Button -->
              <button
                v-if="order.status === 'delivered' && order.ratings?.length === 0"
                @click="openRating(order)"
                class="action-btn rate-btn"
              >
                <i class="bi align-middle" :class="icons.ui.star"></i> Rate Order
              </button>

              <span v-if="order.status === 'delivered' && order.ratings?.length > 0" class="rated-badge">
                <i class="bi align-middle" :class="icons.ui.success"></i> Rated
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Rating Modal -->
    <div v-if="ratingModal" class="modal-overlay" @click.self="ratingModal = false">
      <div class="modal-card">
        <div class="modal-header">
          <h3><i class="bi align-middle" :class="icons.ui.star"></i> Rate Your Order</h3>
          <button @click="ratingModal = false" class="modal-close"><i class="bi" :class="icons.ui.close"></i></button>
        </div>
        <div class="modal-body">
          <p class="modal-store">{{ selectedOrder?.store?.name }}</p>

          <!-- Star Rating -->
          <div class="star-selector">
            <button
              v-for="i in 5"
              :key="i"
              @click="ratingForm.rating = i"
              @mouseover="hoverRating = i"
              @mouseleave="hoverRating = 0"
              :class="['star-btn', { active: i <= (hoverRating || ratingForm.rating) }]"
            >
              <i class="bi" :class="icons.ui.star"></i>
            </button>
          </div>
          <p class="rating-label">
            <i v-if="hoverRating || ratingForm.rating" class="bi align-middle me-1" :class="icons.rating[hoverRating || ratingForm.rating]"></i>
            {{ ratingLabels[hoverRating || ratingForm.rating] || 'Select a rating' }}
          </p>

          <!-- Comment -->
          <textarea
            v-model="ratingForm.comment"
            rows="3"
            placeholder="Write your review here... (optional)"
            class="rating-textarea"
          ></textarea>

          <button @click="submitRating" :disabled="ratingForm.rating === 0 || ratingForm.processing" class="submit-rating-btn">
            {{ ratingForm.processing ? 'Submitting...' : 'Submit Review' }}
            <i v-if="!ratingForm.processing" class="bi align-middle" :class="icons.ui.star"></i>
          </button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { Link, useForm, router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { icons } from '@/config/icons'

const props = defineProps({ orders: Array })

const activeTab = ref('all')
const ratingModal = ref(false)
const selectedOrder = ref(null)
const hoverRating = ref(0)

const tabs = [
  { value: 'all', label: 'All', icon: icons.chart.clipboard },
  { value: 'pending', label: 'Pending', icon: icons.order.pending },
  { value: 'confirmed', label: 'Confirmed', icon: icons.order.confirmed },
  { value: 'preparing', label: 'Preparing', icon: icons.order.preparing },
  { value: 'ready', label: 'Ready', icon: icons.order.ready },
  { value: 'delivered', label: 'Delivered', icon: icons.order.delivered },
]

const filteredOrders = computed(() => {
  if (activeTab.value === 'all') return props.orders
  return props.orders.filter(o => o.status === activeTab.value)
})

const countByStatus = (status) => {
  if (status === 'all') return 0
  return props.orders.filter(o => o.status === status).length
}

const statusIcon = (status) => {
  const map = { pending: icons.order.pending, confirmed: icons.order.confirmed, preparing: icons.order.preparing, ready: icons.order.ready, delivered: icons.order.delivered, cancelled: icons.order.cancelled }
  return map[status] || ''
}

const paymentIcon = (method) => {
  const type = (usePage().props.paymentTypes || []).find(t => t.key === method)
  return type?.icon || ''
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('en-PH', {
    month: 'short', day: 'numeric', year: 'numeric',
    hour: '2-digit', minute: '2-digit'
  })
}

const confirmDelivery = (orderId) => {
  router.patch(route('orders.confirm-delivery', orderId))
}

const cancelOrder = (orderId) => {
  if (confirm('Are you sure you want to cancel this order? It cannot be undone.')) {
    router.patch(route('orders.cancel', orderId))
  }
}

const hideOrder = (orderId) => {
  if (confirm('Hide this order from your personal history? The original order and payment records will remain available to the store and administrators.')) {
    router.post(route('orders.hide', orderId))
  }
}

const ratingForm = useForm({ rating: 0, comment: '', menu_item_id: null })
const ratingLabels = { 1: 'Poor', 2: 'Fair', 3: 'Good', 4: 'Very Good', 5: 'Excellent!' }

const openRating = (order) => {
  selectedOrder.value = order
  ratingForm.rating = 0
  ratingForm.comment = ''
  ratingModal.value = true
}

const submitRating = () => {
  ratingForm.post(route('ratings.store', selectedOrder.value.id), {
    onSuccess: () => { ratingModal.value = false }
  })
}
</script>

<style scoped>
* { box-sizing: border-box; }

.orders-page { font-family: var(--font-family-base); }

.page-header {
  background: var(--color-primary);
  padding: 2rem 2rem 2.5rem;
}
.header-inner { max-width: 900px; margin: 0 auto; }
.page-title { font-family: var(--font-family-heading); font-size: 2rem; font-weight: 800; color: var(--color-on-primary); margin-bottom: 0.25rem; }
.page-sub { color: var(--color-on-primary); font-size: 0.9rem; }

.orders-container { max-width: 900px; margin: 0 auto; padding: 2rem 1.5rem; }

/* Filter Tabs */
.filter-tabs {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
  margin-bottom: 1.5rem;
}
.tab-btn {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.5rem 1rem;
  border-radius: 999px;
  border: 2px solid var(--color-border);
  background: var(--color-background);
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
  color: var(--color-text-muted);
  font-family: var(--font-family-base);
  transition: all 0.2s;
}
.tab-btn.active { background: var(--color-primary); border-color: var(--color-primary); color: var(--color-on-primary); }
.tab-btn:hover:not(.active) { border-color: var(--color-primary); color: var(--color-primary); }
.tab-btn:focus-visible { outline: 2px solid var(--color-primary); outline-offset: 2px; }
.tab-count {
  background: var(--color-danger);
  color: var(--color-on-primary);
  font-size: 0.65rem;
  font-weight: 800;
  padding: 0.1rem 0.4rem;
  border-radius: 999px;
}

/* Empty State */
.empty-state { text-align: center; padding: 4rem 2rem; }
.empty-icon { font-size: 3.5rem; margin-bottom: 1rem; }
.empty-state h3 { font-family: var(--font-family-heading); font-size: 1.25rem; color: var(--color-text); margin-bottom: 0.4rem; }
.empty-state p { color: var(--color-text-muted); margin-bottom: 1.5rem; font-size: 0.9rem; }
.browse-btn {
  display: inline-block;
  background: var(--color-primary);
  color: var(--color-on-primary);
  padding: 0.75rem 2rem;
  border-radius: var(--radius-lg);
  text-decoration: none;
  font-weight: 700;
  transition: all 0.2s;
}
.browse-btn:hover { transform: translateY(-2px); }
.browse-btn:focus-visible { outline: 2px solid var(--color-primary); outline-offset: 2px; }

/* Order Cards */
.orders-list { display: flex; flex-direction: column; gap: 1rem; }
.order-card {
  background: var(--color-background);
  border-radius: var(--radius-lg);
  border: 1px solid var(--color-border);
  overflow: hidden;
}

.order-card-header {
  padding: 1rem 1.25rem;
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  border-bottom: 1px solid var(--color-border);
  gap: 1rem;
}
.order-number { font-family: var(--font-family-base); font-size: 0.8rem; font-weight: 700; color: var(--color-text); margin-bottom: 0.2rem; }
.order-store { font-size: 0.8rem; color: var(--color-text-muted); }

.order-status-group { display: flex; flex-direction: column; gap: 0.35rem; align-items: flex-end; }
.status-badge {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 0.3rem 0.75rem;
  border-radius: 999px;
  letter-spacing: 0.5px;
}
.status-badge.pending { background: var(--color-text-muted); color: var(--color-on-primary); }
.status-badge.confirmed { background: var(--color-primary); color: var(--color-on-primary); }
.status-badge.preparing { background: var(--color-warning); color: var(--color-on-primary); }
.status-badge.ready { background: var(--color-success); color: var(--color-on-primary); }
.status-badge.delivered { background: var(--color-success); color: var(--color-on-primary); }
.status-badge.cancelled { background: var(--color-danger); color: var(--color-on-primary); }

.pay-badge {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 0.2rem 0.6rem;
  border-radius: 999px;
}
.pay-badge.paid { background: var(--color-success); color: var(--color-on-primary); }
.pay-badge.unpaid { background: var(--color-warning); color: var(--color-on-primary); }

.order-items {
  padding: 0.85rem 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
  border-bottom: 1px solid var(--color-border);
}
.order-item {
  display: flex;
  align-items: center;
  font-size: 0.85rem;
  gap: 0.5rem;
}
.order-item-name { flex: 1; color: var(--color-text); font-weight: 500; }
.order-item-qty { color: var(--color-text-muted); }
.order-item-price { font-weight: 700; color: var(--color-primary); min-width: 70px; text-align: right; }

.order-card-footer {
  padding: 0.75rem 1.25rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: var(--color-surface);
  border-bottom: 1px solid var(--color-border);
}
.order-meta { display: flex; gap: 1rem; align-items: center; }
.payment-method { font-size: 0.78rem; color: var(--color-text-muted); font-weight: 600; }
.order-date { font-size: 0.75rem; color: var(--color-text-muted); }
.order-total { display: flex; align-items: center; gap: 0.5rem; }
.total-label { font-size: 0.8rem; color: var(--color-text-muted); }
.total-val { font-weight: 800; color: var(--color-primary); font-size: 1rem; }

.order-actions {
  padding: 0.85rem 1.25rem;
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
  align-items: center;
}
.action-btn {
  padding: 0.5rem 1rem;
  border-radius: var(--radius-md);
  font-size: 0.8rem;
  font-weight: 700;
  font-family: var(--font-family-base);
  cursor: pointer;
  border: none;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  transition: all 0.15s;
}
.action-btn:focus-visible { outline: 2px solid var(--color-primary); outline-offset: 2px; }
.detail-btn { background: var(--color-surface); color: var(--color-text); border: 1px solid var(--color-border); }
.detail-btn:hover { background: var(--color-primary-light); border-color: var(--color-primary); }
.confirm-btn { background: var(--color-primary); color: var(--color-on-primary); border: none; }
.confirm-btn:hover { background: var(--color-primary-hover); transform: translateY(-2px); }

.cancel-btn { background: var(--color-danger); color: var(--color-on-primary); border: none; }
.cancel-btn:hover { background: var(--color-danger); transform: translateY(-2px); }

.hide-btn {
  background: var(--color-surface);
  color: var(--color-text);
  border: 1px solid var(--color-border);
}
.hide-btn:hover {
  border-color: var(--color-danger);
  color: var(--color-danger);
  transform: translateY(-2px);
}

.rate-btn {
  background: #B45309;
  color: #FFFFFF !important;
  border: none;
}
:global(.dark) .rate-btn,
:global([data-theme="dark"]) .rate-btn {
  background: #FBBF24;
  color: #06122A !important;
}
.rate-btn:hover { background: var(--color-warning); }
.rated-badge { font-size: 0.8rem; color: var(--color-success); font-weight: 700; }

/* Rating Modal */
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 1rem;
}
.modal-card {
  background: var(--color-background);
  border-radius: var(--radius-lg);
  width: 100%;
  max-width: 400px;
  border: 1px solid var(--color-border);
  overflow: hidden;
}
.modal-header {
  background: var(--color-primary);
  padding: 1.25rem 1.5rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.modal-header h3 { color: var(--color-on-primary); font-family: var(--font-family-heading); font-weight: 800; font-size: 1.1rem; }
.modal-close { background: rgba(255,255,255,0.2); border: none; border-radius: 50%; width: 28px; height: 28px; color: var(--color-on-primary); cursor: pointer; font-size: 0.85rem; display: flex; align-items: center; justify-content: center; }
.modal-close:hover { background: rgba(255,255,255,0.35); }
.modal-close:focus-visible { outline: 2px solid var(--color-primary-light); outline-offset: 2px; }
.modal-body { padding: 1.5rem; }
.modal-store { color: var(--color-text-muted); font-size: 0.875rem; margin-bottom: 1.25rem; font-weight: 600; }

.star-selector { display: flex; gap: 0.5rem; justify-content: center; margin-bottom: 0.5rem; }
.star-btn {
  font-size: 2.5rem;
  background: none;
  border: none;
  cursor: pointer;
  color: var(--color-border);
  transition: all 0.15s;
  line-height: 1;
}
.star-btn:hover, .star-btn:focus-visible { color: var(--color-primary); outline: none; }
.star-btn.active { color: var(--color-warning); transform: scale(1.1); }

.rating-label { text-align: center; font-size: 0.875rem; color: var(--color-text-muted); font-weight: 600; margin-bottom: 1rem; min-height: 20px; }

.rating-textarea {
  width: 100%;
  border: 2px solid var(--color-border);
  border-radius: var(--radius-md);
  padding: 0.75rem;
  font-family: var(--font-family-base);
  font-size: 0.875rem;
  resize: none;
  color: var(--color-text);
  margin-bottom: 1rem;
}
.rating-textarea {
  background: var(--color-background);
  color: var(--color-text);
}
.rating-textarea::placeholder {
  color: var(--color-text-muted);
  opacity: 1;
}
.rating-textarea:focus { outline: none; border-color: var(--color-primary); }

.submit-rating-btn {
  width: 100%;
  background: var(--color-primary);
  color: var(--color-on-primary);
  border: none;
  border-radius: var(--radius-lg);
  padding: 0.85rem;
  font-size: 0.9rem;
  font-weight: 700;
  font-family: var(--font-family-base);
  cursor: pointer;
  transition: all 0.2s;
}
.submit-rating-btn:hover:not(:disabled) { transform: translateY(-2px); }
.submit-rating-btn:focus-visible { outline: 2px solid var(--color-primary); outline-offset: 2px; }
.submit-rating-btn:disabled { opacity: 0.5; cursor: not-allowed; }
</style>
