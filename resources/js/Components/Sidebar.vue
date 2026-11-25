<template>
  <aside
    class="sticky top-0 z-50 h-screen shrink-0 p-4 transition-all duration-500 lg:p-6"
    :class="collapsed ? 'w-[96px]' : 'w-[300px]'"
  >
    <div class="relative flex h-full flex-col overflow-hidden rounded-xl border border-nc-sidebar-deep bg-nc-sidebar text-nc-sidebar-text">
      <!-- Brand -->
      <div class="flex items-center gap-4 p-6">
        <div
          class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white/15 text-2xl text-white"
          aria-hidden="true"
        >
          <BrandIcon :value="brandIcon" :label="brandTitle" class="h-full w-full p-1 text-2xl" />
        </div>
        <div v-if="!collapsed" class="min-w-0 flex-1">
          <div class="truncate text-base font-black tracking-tight text-white">{{ brandTitle }}</div>
          <div class="mt-1 truncate text-[9px] font-black uppercase tracking-[0.2em] text-nc-sidebar-text/80">{{ brandSubtitle }}</div>
        </div>
      </div>

      <!-- Collapse toggle -->
      <button
        type="button"
        class="absolute right-3 top-16 hidden h-8 w-8 items-center justify-center rounded-xl border border-white/15 bg-white/10 text-xs text-nc-sidebar-text transition-colors hover:bg-white/20 hover:text-white active:scale-90 lg:flex"
        :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
        @click="$emit('update:collapsed', !collapsed)"
      >
        <i class="bi" :class="collapsed ? icons.ui.expand : icons.ui.collapse" aria-hidden="true"></i>
      </button>

      <!-- Navigation -->
      <nav class="custom-scrollbar flex-1 space-y-1.5 overflow-y-auto px-3 pb-4">
        <Link
          v-for="item in items"
          :key="item.route"
          :href="route(item.route)"
          :class="[
            'group flex items-center gap-4 rounded-xl px-4 py-2.5 transition-colors duration-300 active:scale-[0.98]',
            route().current(item.route + '*')
              ? 'bg-nc-sidebar-active text-white'
              : 'text-nc-sidebar-text/85 hover:bg-nc-sidebar-hover hover:text-white',
          ]"
        >
          <div
            :class="[
              'flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-xl text-lg transition-transform duration-300 group-hover:scale-110',
              route().current(item.route + '*')
                ? 'bg-white/20 text-white'
                : 'bg-white/10 text-nc-sidebar-text group-hover:bg-white/15 group-hover:text-white',
            ]"
            aria-hidden="true"
          >
            <BrandIcon :value="item.icon" class="h-full w-full p-1 text-lg" />
          </div>
          <span v-if="!collapsed" class="truncate text-[11px] font-bold uppercase tracking-[0.15em]">{{ item.label }}</span>
          <span
            v-if="!collapsed && item.badge"
            class="ml-auto flex h-5 min-w-[20px] items-center justify-center rounded-full bg-rose-500 px-1.5 text-[9px] font-black text-white"
          >
            {{ item.badge }}
          </span>
        </Link>

        <slot name="extra" />
      </nav>

      <!-- Footer -->
      <div class="border-t border-white/10 p-4">
        <slot name="footer" />
      </div>
    </div>
  </aside>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import BrandIcon from '@/Components/BrandIcon.vue'
import { icons } from '@/config/icons'

defineProps({
  // [{ label, route, icon, badge? }]
  items: { type: Array, default: () => [] },
  collapsed: { type: Boolean, default: false },
  brandTitle: { type: String, default: 'NEMChow AI' },
  brandSubtitle: { type: String, default: '' },
  brandIcon: { type: String, default: icons.nav.stores },
})

defineEmits(['update:collapsed'])
</script>