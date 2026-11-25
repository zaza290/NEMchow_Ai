<template>
  <AdminLayout title="Stores Management">
    <div class="stores-mgmt">
      <!-- Header -->
      <div class="mgmt-header">
        <div>
          <h2 class="mgmt-title"><i class="bi me-1 align-middle" :class="icons.nav.stores" aria-hidden="true"></i>All Stores ({{ stores.length }})</h2>
          <p class="mgmt-sub">Manage all NEMChow AI stores (menu &amp; stock are handled by each vendor)</p>
        </div>
        <button @click="openCreateModal" class="create-btn">+ Add Store</button>
      </div>

      <!-- Stores Grid - same store image as customer Stores page -->
      <div class="stores-grid">
        <div v-for="store in stores" :key="store.id" class="store-card">
          <div class="card-top">
            <img :src="storeImageSrc(store)" :alt="store.name" class="card-store-img" loading="lazy" @error="onStoreImgError" />
            <div class="card-status">
              <button
                @click="toggleStoreStatus(store)"
                :class="['toggle-btn', store.is_open ? 'open' : 'closed']"
              >
                {{ store.is_open ? '● Open' : '● Closed' }}
              </button>
            </div>
          </div>
          <div class="card-body">
            <h3 class="card-name">{{ store.name }}</h3>
            <div class="card-meta">
              <span>{{ (store.menu_items || []).length }} menu items</span>
              <span>·</span>
              <span>{{ store.orders_count || 0 }} orders</span>
            </div>
            <div class="card-rating">
              <span class="star-val"><i class="bi me-1 align-middle" :class="icons.ui.star" aria-hidden="true"></i>{{ parseFloat(store.ratings_avg_rating || 0).toFixed(1) }}</span>
            </div>
            <div class="card-actions">
              <Link :href="route('stores.show', store.slug)" class="card-action-btn menu-btn">
                <i class="bi align-middle" :class="icons.ui.view" aria-hidden="true"></i> View
              </Link>
              <button @click="openEditModal(store)" class="card-action-btn edit-btn"><i class="bi align-middle" :class="icons.ui.edit" aria-hidden="true"></i> Edit</button>
              <button @click="confirmDelete(store)" class="card-action-btn delete-btn"><i class="bi align-middle" :class="icons.ui.trash" aria-hidden="true"></i></button>
            </div>
          </div>
        </div>
      </div>

      <!-- Empty -->
      <div v-if="stores.length === 0" class="empty-state">
        <div class="empty-icon"><i class="bi" :class="icons.nav.stores" aria-hidden="true"></i></div>
        <p>No stores yet. Add your first store!</p>
      </div>
    </div>

    <!-- Create/Edit Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal-card">
        <div class="modal-header">
          <h3><i class="bi me-1 align-middle" :class="editingStore ? icons.ui.edit : icons.ui.plus" aria-hidden="true"></i>{{ editingStore ? 'Edit Store' : 'Add New Store' }}</h3>
          <button @click="closeModal" class="modal-close"><i class="bi" :class="icons.ui.close" aria-hidden="true"></i></button>
        </div>
        <form @submit.prevent="saveStore" class="modal-form">
          <div class="form-group">
            <label>Store Name *</label>
            <input v-model="storeForm.name" type="text" placeholder="e.g. SISIG REPUBLIC" class="form-input" required />
            <span v-if="storeForm.errors.name" class="form-error">{{ storeForm.errors.name }}</span>
          </div>
          <div class="form-group">
            <label>Description</label>
            <textarea v-model="storeForm.description" rows="2" placeholder="Brief description..." class="form-input form-textarea"></textarea>
          </div>
          <div class="form-group">
            <label>Status</label>
            <select v-model="storeForm.is_open" class="form-input">
              <option :value="true">Open</option>
              <option :value="false">Closed</option>
            </select>
          </div>
          <template v-if="!editingStore">
            <div class="vendor-section-title">Vendor Account</div>
            <div class="form-group">
              <label>Vendor Name *</label>
              <input v-model="storeForm.vendor_name" type="text" placeholder="Vendor or operator name" class="form-input" required />
              <span v-if="storeForm.errors.vendor_name" class="form-error">{{ storeForm.errors.vendor_name }}</span>
            </div>
            <div class="form-group">
              <label>Vendor Email *</label>
              <input v-model="storeForm.vendor_email" type="email" placeholder="vendor@example.com" class="form-input" required />
              <span v-if="storeForm.errors.vendor_email" class="form-error">{{ storeForm.errors.vendor_email }}</span>
            </div>
            <div class="form-group">
              <label>Password *</label>
              <input v-model="storeForm.vendor_password" type="password" placeholder="At least 8 characters" class="form-input" required minlength="8" />
              <span v-if="storeForm.errors.vendor_password" class="form-error">{{ storeForm.errors.vendor_password }}</span>
            </div>
            <div class="form-group">
              <label>Confirm Password *</label>
              <input v-model="storeForm.vendor_password_confirmation" type="password" placeholder="Repeat password" class="form-input" required minlength="8" />
            </div>
          </template>
          <div class="modal-footer">
            <button type="button" @click="closeModal" class="cancel-btn">Cancel</button>
            <button type="submit" :disabled="storeForm.processing" class="save-btn">
              <span v-if="storeForm.processing" class="spinner"></span>
              {{ storeForm.processing ? 'Saving...' : (editingStore ? 'Update Store' : 'Create Store') }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Delete Confirm Modal -->
    <div v-if="deleteTarget" class="modal-overlay" @click.self="deleteTarget = null">
      <div class="modal-card delete-modal">
        <div class="delete-icon"><i class="bi" :class="icons.ui.trash" aria-hidden="true"></i></div>
        <h3 class="delete-title">Delete Store?</h3>
        <p class="delete-desc">Are you sure you want to delete <strong>{{ deleteTarget.name }}</strong>? This cannot be undone.</p>
        <div class="delete-actions">
          <button @click="deleteTarget = null" class="cancel-btn">Cancel</button>
          <button @click="deleteStore" class="delete-confirm-btn">Yes, Delete</button>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { icons } from '@/config/icons'
import { useStorageUrl } from '@/Composables/useStorageUrl'

const { storageUrl } = useStorageUrl()

const props = defineProps({ stores: Array })

const showModal = ref(false)
const editingStore = ref(null)
const deleteTarget = ref(null)

const storeForm = useForm({
  name: '',
  description: '',
  is_open: true,
  vendor_name: '',
  vendor_email: '',
  vendor_password: '',
  vendor_password_confirmation: '',
})

const openCreateModal = () => {
  editingStore.value = null
  storeForm.reset()
  storeForm.is_open = true
  showModal.value = true
}

const openEditModal = (store) => {
  editingStore.value = store
  storeForm.name = store.name
  storeForm.description = store.description || ''
  storeForm.is_open = store.is_open
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
  editingStore.value = null
  storeForm.reset()
}

const saveStore = () => {
  if (editingStore.value) {
    storeForm.put(route('admin.stores.update', { store: editingStore.value.slug }), {
      onSuccess: () => closeModal()
    })
  } else {
    storeForm.post(route('admin.stores.store'), {
      onSuccess: () => closeModal()
    })
  }
}

const confirmDelete = (store) => {
  deleteTarget.value = store
}

const deleteStore = () => {
  router.delete(route('admin.stores.destroy', { store: deleteTarget.value.slug }), {
    onSuccess: () => { deleteTarget.value = null }
  })
}

const toggleStoreStatus = (store) => {
  router.patch(route('admin.stores.update', { store: store.slug }), {
    name: store.name,
    is_open: !store.is_open,
  }, { preserveScroll: true })
}

/** Same store image as customer Stores page & Admin Dashboard */
const DEFAULT_STORE_IMAGE = 'https://images.unsplash.com/photo-1555392886-6f5ac0d4c58b?w=400&h=240&fit=crop&q=80'

function storeImageSrc(store) {
  if (!store) return DEFAULT_STORE_IMAGE
  if (store.image) {
    if (String(store.image).startsWith('http')) return store.image
    return storageUrl(store.image)
  }
  return DEFAULT_STORE_IMAGE
}

function onStoreImgError(e) {
  e.target.src = DEFAULT_STORE_IMAGE
}
</script>

<style scoped>
* { box-sizing: border-box; }
.stores-mgmt { font-family: var(--font-family-base); }

.mgmt-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem; gap: 1rem; flex-wrap: wrap; }
.mgmt-title { font-family: var(--font-family-heading); font-size: 1.25rem; font-weight: 800; color: var(--color-text); }
.mgmt-sub { font-size: 0.8rem; color: var(--color-text-muted); margin-top: 0.2rem; }
.create-btn {
  background-color: var(--color-primary);
  color: var(--color-on-primary);
  border: none;
  border-radius: 10px;
  padding: 0.7rem 1.25rem;
  font-weight: 700;
  font-size: 0.875rem;
  font-family: var(--font-family-base);
  cursor: pointer;
  white-space: nowrap;
  transition: all 0.2s;
}
.create-btn:hover { transform: translateY(-2px); }

.stores-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
  gap: 1.25rem;
}

.store-card {
  background-color: var(--color-background);
  border-radius: 12px;
  overflow: hidden;
  border: 1px solid var(--color-border);
  transition: border-color 0.2s;
}
.store-card:hover { border-color: var(--color-primary); }

.card-top {
  height: 120px;
  position: relative;
  overflow: hidden;
  background-color: var(--color-primary-light);
}
.card-store-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}
.card-status { position: absolute; top: 0.6rem; right: 0.6rem; }
.toggle-btn {
  font-size: 0.68rem;
  font-weight: 700;
  padding: 0.2rem 0.55rem;
  border-radius: 999px;
  border: none;
  cursor: pointer;
  font-family: var(--font-family-base);
  transition: all 0.15s;
}
.toggle-btn.open { background-color: var(--color-primary); color: var(--color-on-primary); }
.toggle-btn.closed { background-color: var(--color-danger); color: var(--color-on-primary); }

.card-body { padding: 1rem 1.1rem; }
.card-name { font-family: var(--font-family-heading); font-size: 0.9rem; font-weight: 800; color: var(--color-text); margin-bottom: 0.4rem; line-height: 1.3; }
.card-meta { font-size: 0.75rem; color: var(--color-text-muted); margin-bottom: 0.3rem; display: flex; gap: 0.4rem; }
.card-rating { margin-bottom: 0.85rem; }
.star-val { font-size: 0.8rem; font-weight: 700; color: var(--color-food-text); }

.card-actions { display: flex; gap: 0.4rem; flex-wrap: wrap; }
.card-action-btn {
  padding: 0.4rem 0.65rem;
  border-radius: 8px;
  font-size: 0.75rem;
  font-weight: 700;
  border: none;
  cursor: pointer;
  font-family: var(--font-family-base);
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  transition: all 0.15s;
}
.menu-btn { background-color: var(--color-primary-light); color: var(--color-primary); }
.menu-btn:hover { background-color: var(--color-primary-light); }
.edit-btn { background-color: var(--color-primary-light); color: var(--color-warning); }
.edit-btn:hover { background-color: var(--color-primary-light); }
.delete-btn { background-color: var(--color-primary-light); color: var(--color-danger); }
.delete-btn:hover { background-color: var(--color-primary-light); }

.empty-state { text-align: center; padding: 4rem; color: var(--color-text-muted); }
.empty-icon { font-size: 3rem; margin-bottom: 0.75rem; }

/* Modal */
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.5);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 1rem;
}
.modal-card {
  background-color: var(--color-background);
  border: 1px solid var(--color-border);
  border-radius: 12px;
  width: 100%;
  max-width: 460px;
  overflow: hidden;
}
.modal-header {
  background-color: var(--color-primary);
  padding: 1.25rem 1.5rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.modal-header h3 { color: var(--color-on-primary); font-family: var(--font-family-heading); font-weight: 800; }
.modal-close { background: rgba(255,255,255,0.2); border: none; border-radius: 50%; width: 28px; height: 28px; color: var(--color-on-primary); cursor: pointer; font-size: 0.85rem; }

.modal-form { padding: 1.5rem; display: flex; flex-direction: column; gap: 1rem; }
.form-group { display: flex; flex-direction: column; gap: 0.35rem; }
.form-group label { font-size: 0.825rem; font-weight: 600; color: var(--color-text); }
.vendor-section-title {
  font-size: 0.75rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: var(--color-primary);
  padding-top: 0.25rem;
  border-top: 1px solid var(--color-border);
}
.form-input {
  border: 2px solid var(--color-border);
  border-radius: 10px;
  padding: 0.65rem 0.85rem;
  font-size: 0.875rem;
  font-family: var(--font-family-base);
  background-color: var(--color-background);
  color: var(--color-text);
  transition: border-color 0.2s;
  width: 100%;
}
.form-input:focus { outline: none; border-color: var(--color-primary); }
.form-textarea { resize: none; }
.form-error { color: var(--color-danger); font-size: 0.75rem; }

.modal-footer { display: flex; gap: 0.75rem; justify-content: flex-end; }
.cancel-btn {
  padding: 0.65rem 1.25rem;
  border-radius: 10px;
  border: 2px solid var(--color-border);
  background-color: var(--color-background);
  color: var(--color-text-muted);
  font-weight: 700;
  font-family: var(--font-family-base);
  cursor: pointer;
  font-size: 0.875rem;
}
.save-btn {
  padding: 0.65rem 1.5rem;
  border-radius: 10px;
  border: none;
  background-color: var(--color-primary);
  color: var(--color-on-primary);
  font-weight: 700;
  font-family: var(--font-family-base);
  cursor: pointer;
  font-size: 0.875rem;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}
.save-btn:disabled { opacity: 0.6; cursor: not-allowed; }

/* Delete Modal */
.delete-modal { padding: 2rem 2rem 1.5rem; text-align: center; }
.delete-icon { font-size: 3rem; margin-bottom: 0.75rem; }
.delete-title { font-family: var(--font-family-heading); font-size: 1.2rem; font-weight: 800; color: var(--color-text); margin-bottom: 0.5rem; }
.delete-desc { font-size: 0.875rem; color: var(--color-text-muted); margin-bottom: 1.5rem; }
.delete-desc strong { color: var(--color-text); }
.delete-actions { display: flex; gap: 0.75rem; justify-content: center; }
.delete-confirm-btn {
  padding: 0.65rem 1.5rem;
  border-radius: 10px;
  border: none;
  background-color: var(--color-danger);
  color: var(--color-on-primary);
  font-weight: 700;
  font-family: var(--font-family-base);
  cursor: pointer;
  font-size: 0.875rem;
  transition: background-color 0.2s;
}
.delete-confirm-btn:hover { background-color: var(--color-danger); }

.cancel-btn:hover { border-color: var(--color-accent-text); color: var(--color-accent-hover); }
.create-btn:focus-visible, .cancel-btn:focus-visible, .save-btn:focus-visible,
.delete-confirm-btn:focus-visible, .toggle-btn:focus-visible, .modal-close:focus-visible,
.menu-btn:focus-visible, .edit-btn:focus-visible, .delete-btn:focus-visible {
  outline: 2px solid var(--color-accent-text);
  outline-offset: 2px;
}

.spinner { width: 14px; height: 14px; border: 2px solid rgba(255,255,255,0.3); border-top-color: white; border-radius: 50%; animation: spin 0.8s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
</style>
