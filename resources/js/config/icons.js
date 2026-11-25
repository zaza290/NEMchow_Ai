// Central Bootstrap Icons map.
//
// The actual values now live in resources/js/config/brand.js (the single source
// of truth for logos and icons). This module simply re-exports the icon groups
// so existing `import { icons } from '@/config/icons'` statements keep working.
//
// To change an icon or turn it into an image, edit resources/js/config/brand.js.
//
// Only the icon FONT is loaded (resources/js/app.js imports
// 'bootstrap-icons/font/bootstrap-icons.css'); the Bootstrap CSS framework is
// intentionally NOT included so it cannot clash with Tailwind.

import { brand } from './brand'

export const icons = {
  // Sidebar / navigation
  nav: brand.nav,

  // Dashboard stat cards
  stats: brand.stats,

  // Layout / header / buttons / misc UI
  ui: brand.ui,

  // Auth / account / security
  auth: brand.auth,

  // Charts / reports / dashboards
  chart: brand.chart,

  // Customer-facing order status / ratings
  order: brand.order,
  rating: brand.rating,
}

export default icons
