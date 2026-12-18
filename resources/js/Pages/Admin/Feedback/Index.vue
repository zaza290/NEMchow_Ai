<template>
  <AdminLayout>
    <div class="space-y-6">
      <!-- Page heading -->
      <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 class="text-2xl font-black text-slate-900 dark:text-white">
            Customer Feedback
          </h1>
          <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
            View customer ratings and comments for stores and food items.
          </p>
        </div>

        <div class="inline-flex items-center gap-2 self-start rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
          <i class="bi bi-shield-lock"></i>
          Read-only
        </div>
      </div>

      <!-- Summary cards -->
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div
          v-for="card in summaryCards"
          :key="card.label"
          class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900"
        >
          <div class="flex items-center justify-between">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              {{ card.label }}
            </p>
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-lg text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
              <i class="bi" :class="card.icon"></i>
            </span>
          </div>
          <p class="mt-4 text-3xl font-black text-slate-900 dark:text-white">
            {{ card.value }}
          </p>
        </div>
      </div>

      <!-- Filters -->
      <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
        <div class="mb-4 flex items-center gap-2">
          <i class="bi bi-funnel text-blue-600 dark:text-blue-400"></i>
          <h2 class="font-black text-slate-900 dark:text-white">Search and Filters</h2>
        </div>

        <form @submit.prevent="applyFilters" class="space-y-4">
          <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
            <div>
              <label class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">
                Search
              </label>
              <input
                v-model="filters.search"
                type="search"
                placeholder="Customer, store, food, comment..."
                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:focus:ring-blue-950"
              />
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">
                Feedback Type
              </label>
              <select v-model="filters.type" class="filter-control">
                <option value="">All types</option>
                <option value="store">Store ratings</option>
                <option value="food">Food ratings</option>
              </select>
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">
                Rating
              </label>
              <select v-model="filters.rating" class="filter-control">
                <option value="">All ratings</option>
                <option v-for="value in [5, 4, 3, 2, 1]" :key="value" :value="String(value)">
                  {{ value }} stars
                </option>
              </select>
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">
                Store
              </label>
              <select v-model="filters.store_id" class="filter-control">
                <option value="">All stores</option>
                <option v-for="store in stores" :key="store.id" :value="String(store.id)">
                  {{ store.name }}
                </option>
              </select>
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">
                Food Item
              </label>
              <select v-model="filters.menu_item_id" class="filter-control">
                <option value="">All food items</option>
                <option v-for="item in menuItems" :key="item.id" :value="String(item.id)">
                  {{ item.name }}
                </option>
              </select>
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">
                Date From
              </label>
              <input v-model="filters.date_from" type="date" class="filter-control" />
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">
                Date To
              </label>
              <input v-model="filters.date_to" type="date" class="filter-control" />
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">
                Sort By
              </label>
              <select v-model="filters.sort" class="filter-control">
                <option value="newest">Newest first</option>
                <option value="oldest">Oldest first</option>
                <option value="highest">Highest rating</option>
                <option value="lowest">Lowest rating</option>
              </select>
            </div>
          </div>

          <div class="flex flex-wrap gap-2">
            <button
              type="submit"
              class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-black uppercase tracking-wider text-white transition hover:bg-blue-700"
            >
              <i class="bi bi-search"></i>
              Apply Filters
            </button>

            <button
              type="button"
              @click="clearFilters"
              class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-5 py-2.5 text-xs font-black uppercase tracking-wider text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
            >
              <i class="bi bi-arrow-counterclockwise"></i>
              Clear
            </button>
          </div>
        </form>
      </section>

      <!-- Feedback table -->
      <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">
        <div class="flex flex-col gap-2 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between dark:border-slate-700">
          <div>
            <h2 class="font-black text-slate-900 dark:text-white">Customer Ratings and Comments</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
              Showing {{ ratings.from ?? 0 }}–{{ ratings.to ?? 0 }} of {{ ratings.total }} records
            </p>
          </div>
          <span class="text-xs font-bold text-slate-500 dark:text-slate-400">
            15 records per page
          </span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full min-w-[950px] text-left text-sm">
            <thead class="bg-slate-50 text-[10px] font-black uppercase tracking-wider text-slate-500 dark:bg-slate-800/70 dark:text-slate-400">
              <tr>
                <th class="px-5 py-4">Customer</th>
                <th class="px-5 py-4">Store</th>
                <th class="px-5 py-4">Rated Item</th>
                <th class="px-5 py-4">Rating</th>
                <th class="px-5 py-4">Comment</th>
                <th class="px-5 py-4">Date Submitted</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
              <tr v-for="rating in ratings.data" :key="rating.id" class="transition hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                <td class="px-5 py-4">
                  <div class="font-bold text-slate-800 dark:text-slate-100">
                    {{ rating.user?.name || 'Unknown customer' }}
                  </div>
                  <div class="mt-1 text-[11px] text-slate-400">
                    Rating #{{ rating.id }}
                  </div>
                </td>

                <td class="px-5 py-4 text-slate-600 dark:text-slate-300">
                  {{ rating.store?.name || 'Unknown store' }}
                </td>

                <td class="px-5 py-4">
                  <span
                    class="rounded-lg px-2.5 py-1 text-[10px] font-black uppercase"
                    :class="rating.menu_item
                      ? 'bg-purple-50 text-purple-700 dark:bg-purple-950/50 dark:text-purple-300'
                      : 'bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300'"
                  >
                    {{ rating.menu_item?.name || 'Store rating' }}
                  </span>
                </td>

                <td class="px-5 py-4">
                  <div class="flex items-center gap-1 whitespace-nowrap">
                    <span
                      v-for="star in 5"
                      :key="star"
                      class="text-base"
                      :class="star <= Number(rating.rating) ? 'text-amber-400' : 'text-slate-300 dark:text-slate-600'"
                    >★</span>
                    <span class="ml-1 text-xs font-black text-slate-700 dark:text-slate-200">
                      {{ rating.rating }}/5
                    </span>
                  </div>
                </td>

                <td class="max-w-xs px-5 py-4 text-slate-600 dark:text-slate-300">
                  <p v-if="rating.comment" class="whitespace-normal break-words">
                    {{ rating.comment }}
                  </p>
                  <span v-else class="text-xs italic text-slate-400">
                    No written comment
                  </span>
                </td>

                <td class="whitespace-nowrap px-5 py-4 text-xs text-slate-500 dark:text-slate-400">
                  {{ formatDate(rating.created_at) }}
                </td>
              </tr>

              <tr v-if="!ratings.data.length">
                <td colspan="6" class="px-5 py-16 text-center">
                  <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400 dark:bg-slate-800">
                    <i class="bi bi-chat-square-text"></i>
                  </div>
                  <p class="mt-4 font-bold text-slate-700 dark:text-slate-200">
                    No feedback found
                  </p>
                  <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Try changing your search or filter settings.
                  </p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div
          v-if="ratings.links?.length > 3"
          class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-5 py-4 dark:border-slate-700"
        >
          <p class="text-xs text-slate-500 dark:text-slate-400">
            Page {{ ratings.current_page }} of {{ ratings.last_page }}
          </p>

          <div class="flex flex-wrap gap-1">
            <template v-for="(link, index) in ratings.links" :key="index">
              <Link
                v-if="link.url"
                :href="link.url"
                preserve-scroll
                class="rounded-lg border px-3 py-2 text-xs font-bold transition"
                :class="link.active
                  ? 'border-blue-600 bg-blue-600 text-white'
                  : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800'"
              >
                {{ link.label.replace('&laquo;', '‹').replace('&raquo;', '›') }}
              </Link>
              <span
                v-else
                class="rounded-lg border border-slate-100 px-3 py-2 text-xs text-slate-300 dark:border-slate-800 dark:text-slate-600"
              >
                {{ link.label.replace('&laquo;', '‹').replace('&raquo;', '›') }}
              </span>
            </template>
          </div>
        </div>
      </section>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, reactive } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'

const props = defineProps({
  ratings: { type: Object, required: true },
  summary: { type: Object, required: true },
  stores: { type: Array, default: () => [] },
  menuItems: { type: Array, default: () => [] },
  filters: { type: Object, required: true },
})

const filters = reactive({
  search: props.filters.search || '',
  type: props.filters.type || '',
  rating: props.filters.rating || '',
  store_id: props.filters.store_id || '',
  menu_item_id: props.filters.menu_item_id || '',
  date_from: props.filters.date_from || '',
  date_to: props.filters.date_to || '',
  sort: props.filters.sort || 'newest',
})

const summaryCards = computed(() => [
  {
    label: 'Total Ratings',
    value: props.summary.total,
    icon: 'bi-chat-square-text',
  },
  {
    label: 'Average Rating',
    value: `${Number(props.summary.average || 0).toFixed(2)} / 5`,
    icon: 'bi-star-fill',
  },
  {
    label: 'Store Ratings',
    value: props.summary.store_total,
    icon: 'bi-shop',
  },
  {
    label: 'Food Ratings',
    value: props.summary.food_total,
    icon: 'bi-egg-fried',
  },
])

function applyFilters() {
  const parameters = Object.fromEntries(
    Object.entries(filters)
      .map(([key, value]) => [key, typeof value === 'string' ? value.trim() : value])
      .filter(([, value]) => value !== '' && value !== null)
  )

  router.get(route('admin.feedback.index'), parameters, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  })
}

function clearFilters() {
  Object.assign(filters, {
    search: '',
    type: '',
    rating: '',
    store_id: '',
    menu_item_id: '',
    date_from: '',
    date_to: '',
    sort: 'newest',
  })

  router.get(route('admin.feedback.index'), {}, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  })
}

function formatDate(value) {
  if (!value) return '—'

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) return '—'

  return date.toLocaleString('en-PH', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
  })
}
</script>

<style scoped>
.filter-control {
  width: 100%;
  border: 1px solid rgb(226 232 240);
  border-radius: 0.75rem;
  background: white;
  padding: 0.625rem 0.75rem;
  font-size: 0.875rem;
  color: rgb(15 23 42);
  outline: none;
}

.filter-control:focus {
  border-color: rgb(59 130 246);
  box-shadow: 0 0 0 2px rgb(219 234 254);
}

:global(.dark) .filter-control {
  border-color: rgb(51 65 85);
  background: rgb(30 41 59);
  color: white;
}

:global(.dark) .filter-control:focus {
  box-shadow: 0 0 0 2px rgb(30 58 138);
}
</style>