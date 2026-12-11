<template>
  <AppLayout title="All Stores">
    <div class="stores-page space-y-10 md:space-y-16">
      <!-- Hero Section - Native App Style -->
      <header class="store-hero relative overflow-hidden rounded-2xl md:rounded-[3.5rem] py-8 md:py-20 px-5 md:px-16">
        <div class="absolute inset-0 opacity-40">
          <img src="https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=1000&q=70" alt="" class="w-full h-full object-cover" />
        </div>
        <div class="absolute inset-0"></div>

        <div class="relative z-10 max-w-2xl">
          <div class="inline-flex items-center gap-2 px-3 py-1 mb-6 bg-blue-500/20 border border-blue-400/20 rounded-full">
            <span class="text-[10px] font-black uppercase tracking-[0.2em] text-blue-300">NEMSU Campus</span>
          </div>
          <h1 class="store-hero-title text-[clamp(2.25rem,10vw,5rem)] font-black text-white leading-[0.92] mb-4 tracking-tighter">
            Craving <br/>
            <span class="text-blue-500">Something?</span>
          </h1>
          <p class="text-[clamp(1rem,2vw,1.25rem)] font-medium text-slate-300 leading-relaxed mb-8 max-w-md">
            The fastest way to get your favorite campus meals delivered.
          </p>
        </div>
      </header>

      <!-- Search & Categories - Fixed on Scroll on Mobile? -->
      <section class="sticky top-14 md:top-24 z-30 py-1">
        <div class="store-search rounded-xl p-2 flex items-center gap-2 border border-slate-200/50 dark:border-slate-700/50 bg-white dark:bg-slate-800">
          <div class="flex-1 flex items-center px-4 gap-3">
            <i class="bi text-xl" :class="icons.ui.search" aria-hidden="true"></i>
            <input
              v-model="search"
              type="text"
              placeholder="Search dishes or stores..."
              class="w-full bg-transparent border-none focus:ring-0 text-slate-900 dark:text-white font-bold placeholder:text-slate-400 py-3 text-[clamp(0.875rem,1.5vw,1rem)]"
            />
          </div>
        </div>
      </section>

      <!-- Store Grid - App-like Cards -->
      <section>
        <div class="mobile-section-heading flex items-center justify-between mb-4 px-1">
          <h2 class="text-[clamp(1.5rem,4vw,2.5rem)] font-black text-slate-900 dark:text-white tracking-tighter">Featured Stores</h2>
          <span class="text-[10px] font-black uppercase tracking-widest text-slate-400">{{ filteredStores.length }} Results</span>
        </div>

        <div v-if="filteredStores.length === 0" class="flex flex-col items-center justify-center py-20 bg-white dark:bg-slate-800 rounded-[3rem] border-2 border-dashed border-slate-100 dark:border-slate-700">
          <i class="bi text-6xl mb-4" :class="icons.ui.empty" aria-hidden="true"></i>
          <p class="text-[clamp(1rem,2vw,1.25rem)] font-black text-slate-900 dark:text-white">Nothing here yet</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 md:gap-8">
          <Link
            v-for="store in filteredStores"
            :key="store.id"
            :href="route('stores.show', store.slug)"
            class="store-card group flex flex-col bg-white dark:bg-slate-800 rounded-2xl overflow-hidden transition-colors border border-slate-200 dark:border-slate-700"
          >
            <!-- Card Image -->
            <div class="relative h-40 md:h-56 overflow-hidden">
              <img
                :src="storeImageSrc(store)"
                :alt="store.name"
                class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110"
                @error="(e) => e.target.src = imageFallback"
              />
              <div class="absolute inset-0 opacity-60"></div>

              <!-- Open/Closed Badge -->
              <div class="absolute top-4 left-4">
                <span :class="[
                  'px-3 py-1 rounded-xl text-[9px] font-black uppercase tracking-widest border',
                  isStoreOpen(store)
                    ? 'bg-emerald-500 text-white border-emerald-400/30'
                    : 'bg-rose-500 text-white border-rose-400/30'
                ]">
                  {{ isStoreOpen(store) ? 'Open' : 'Closed' }}
                </span>
              </div>

              <!-- Rating Badge -->
              <div class="absolute bottom-4 right-4 bg-white/90 dark:bg-slate-800/90 px-2 py-1 rounded-lg flex items-center gap-1">
                <i class="bi text-amber-500 text-xs" :class="icons.ui.star" aria-hidden="true"></i>
                <span class="text-[10px] font-black text-slate-900 dark:text-white">{{ formatRating(store.ratings_avg_rating) }}</span>
              </div>
            </div>

            <!-- Card Body -->
            <div class="p-4 md:p-8 flex-1 flex flex-col">
              <h3 class="text-lg md:text-[clamp(1.25rem,3vw,1.75rem)] font-black text-slate-900 dark:text-white tracking-tight mb-1 group-hover:text-blue-600 transition-colors">
                {{ store.name }}
              </h3>

              <p class="text-[clamp(0.75rem,1.5vw,0.875rem)] font-medium text-slate-500 dark:text-slate-400 line-clamp-2 mb-6 leading-relaxed">
                {{ store.description || 'Quality food and quick service at NEMSU.' }}
              </p>

              <!-- Mini Menu Preview (Native App Style) -->
              <div class="flex gap-2 mb-6 overflow-x-auto no-scrollbar pb-1">
                <template v-for="item in (store.menu_items || []).slice(0, 2)" :key="item.id">
                  <span class="shrink-0 px-3 py-1.5 bg-slate-50 dark:bg-slate-900/50 text-slate-600 dark:text-slate-400 text-[9px] font-black uppercase tracking-widest rounded-xl border border-slate-100 dark:border-slate-700/50">
                    {{ item.name }}
                  </span>
                </template>
                <span v-if="(store.menu_items || []).length > 2" class="shrink-0 px-3 py-1.5 bg-blue-50 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400 text-[9px] font-black uppercase tracking-widest rounded-xl">
                  +{{ (store.menu_items || []).length - 2 }}
                </span>
              </div>

              <div class="mt-auto flex items-center justify-between pt-6 border-t border-slate-50 dark:border-slate-700/50">
                <div class="flex flex-col">
                  <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-0.5">Delivery</span>
                  <span class="text-xs font-bold text-slate-900 dark:text-white">15-25 min</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center group-hover:scale-110 transition-transform">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd" />
                  </svg>
                </div>
              </div>
            </div>
          </Link>
        </div>
      </section>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { icons } from '@/config/icons'
import { useStorageUrl } from '@/Composables/useStorageUrl'

const { storageUrl } = useStorageUrl()

const props = defineProps({ stores: Array })

const search = ref('')

const filteredStores = computed(() => {
  const list = props.stores || []
  if (!search.value.trim()) return list
  const q = search.value.toLowerCase()
  return list.filter(s =>
    (s.name || '').toLowerCase().includes(q) ||
    (s.menu_items || []).some(m => (m.name || '').toLowerCase().includes(q))
  )
})

const DEFAULT_STORE_IMAGE = 'https://images.unsplash.com/photo-1555392886-6f5ac0d4c58b?w=400&h=240&fit=crop&q=80'
const imageFallback = 'data:image/svg+xml,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="400" height="240" viewBox="0 0 400 240"><rect fill="#C9DDF8" width="400" height="240"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="#6B7280" font-family="sans-serif" font-size="14">Store</text></svg>')

function storeImageSrc(store) {
  if (!store) return DEFAULT_STORE_IMAGE
  if (store.image) {
    if (String(store.image).startsWith('http') || String(store.image).startsWith('/images/')) return store.image
    return storageUrl(store.image)
  }
  return DEFAULT_STORE_IMAGE
}

function isStoreOpen(store) {
  return store.is_open === 1 || store.is_open === true
}

function formatRating(val) {
  const n = Number(val)
  if (Number.isNaN(n)) return 'â€”'
  return n.toFixed(1)
}
</script>

<style scoped>
.stores-page {
  @apply space-y-5;
}

@media (max-width: 767px) {
  .store-hero {
    min-height: 220px;
    background: #19B8D7;
  }

  .store-hero h1 span {
    color: #FFFFFF;
  }

  .store-hero p {
    color: rgba(255, 255, 255, 0.88);
  }

  .store-search {
    background: #FFFFFF;
  }

  .store-search i {
    color: #19B8D7;
  }

  .store-card {
    background: #FFFFFF;
    border-color: #D9EEF2;
  }

  .store-card h3 {
    color: #18384A;
  }

  .store-card [class*="text-blue"] {
    color: #087E9C;
  }

  .store-card [class*="bg-blue"] {
    background-color: #19B8D7;
  }

  .store-hero {
    min-height: 220px;
  }

  .store-hero-title {
    max-width: 280px;
  }

  .store-card {
    border-radius: 14px;
  }
}

.no-scrollbar::-webkit-scrollbar {
  display: none;
}
.no-scrollbar {
  -ms-overflow-style: none;
  scrollbar-width: none;
}

@keyframes slide-up {
  from { transform: translateY(100%); }
  to { transform: translateY(0); }
}

.animate-slide-up {
  animation: slide-up 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}

/* NEMCHOW STORE MOBILE DARK MODE FIX */
@media (max-width: 767px) {
  :global(html.dark) .store-search {
    background: #0E2140 !important;
    border-color: #24395E !important;
  }

  :global(html.dark) .store-search input {
    color: #E5EDF9 !important;
    caret-color: #E5EDF9;
  }

  :global(html.dark) .store-search input::placeholder {
    color: #A9BBD6 !important;
  }

  :global(html.dark) .store-search i {
    color: #22D3EE !important;
  }

  :global(html.dark) .store-card {
    background: #0E2140 !important;
    border-color: #24395E !important;
  }

  :global(html.dark) .store-card h3 {
    color: #E5EDF9 !important;
  }

  :global(html.dark) .store-card p {
    color: #A9BBD6 !important;
  }

  :global(html.dark) .store-card [class*="text-blue"] {
    color: #93C5FD !important;
  }

  :global(html.dark) .store-card [class*="bg-blue"] {
    background-color: #19B8D7 !important;
  }
}
</style>

