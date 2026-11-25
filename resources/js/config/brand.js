// Central brand + icon configuration for NEMChow AI.
//
// ---------------------------------------------------------------------------
// HOW TO CHANGE A LOGO OR ICON
// ---------------------------------------------------------------------------
// To change the logo, replace the transparent PNG at
// public/images/brand/nemchow-logo.png (keep the name) or change the path here.
//
// 1. Put your image file in  public/images/brand/   (logos)
//    or                     public/images/icons/   (nav / menu icons).
//    Transparent PNG or SVG preferred.
// 2. Find the matching key below and set it to the public path, e.g.
//        admin: '/images/brand/logo-admin.png'
// 3. Run `npm run build` (or keep `npm run dev` running) and hard-refresh the
//    browser (Ctrl+F5).
//
// NOTE: paths are case-sensitive on Linux/production even though Windows is
// not — keep the exact casing, e.g. '/images/brand/nemchow-logo.png'.
//
// EVERY value below may be ANY of:
//   - a Bootstrap Icons class -> 'bi-shop'                     (renders <i class="bi bi-shop">)
//   - an image path or URL    -> '/images/brand/logo-admin.png' or 'https://...'
//   - an emoji / text         -> '🍜'                          (rendered verbatim)
//
// Components render these through <BrandIcon> (resources/js/Components/BrandIcon.vue),
// so swapping the value here is all that is needed — no component code changes.
//
// `resources/js/config/icons.js` re-exports the groups below, so every existing
// `import { icons } from '@/config/icons'` keeps working unchanged.

// Brand logos. These are the marks shown in the sidebar / navbar / login pages.
// The whole app uses one logo image: the transparent PNG
// public/images/brand/nemchow-logo.png (keep the exact casing — Linux/production
// is case-sensitive). It is the blue app-icon tile with the blurred background,
// food photos and tagline removed, so it drops cleanly onto any blue box.
const brandLogos = {
  // Admin console logo (sidebar + admin login page).
  admin: '/images/brand/nemchow-logo.png',
  // Vendor console logo (sidebar + vendor login page).
  vendor: '/images/brand/nemchow-logo.png',
  // Customer-facing logo (customer navbar, login, register, welcome, auth pages).
  customer: '/images/brand/nemchow-logo.png',
  // Generic fallback logo used by <ApplicationLogo> (Breeze layouts).
  // Set to '' to fall back to the built-in inline SVG instead.
  default: '/images/brand/nemchow-logo.png',
  // Browser tab icon (see resources/views/app.blade.php — keep the two in sync).
  favicon: '/images/brand/nemchow-logo-64.png',
}

export const brand = {
  // ------------------------------------------------------------------
  // Brand logos
  // ------------------------------------------------------------------
  brand: brandLogos,

  // ------------------------------------------------------------------
  // Sidebar / navigation menu icons
  // ------------------------------------------------------------------
  nav: {
    dashboard: 'bi-speedometer2',
    pos: 'bi-receipt',
    orders: 'bi-cart',
    inventory: 'bi-box-seam',
    menu: 'bi-journal-text',
    reports: 'bi-graph-up',
    settings: 'bi-gear',
    profile: 'bi-person-circle',
    stores: 'bi-shop',
    payments: 'bi-credit-card',
    income: 'bi-cash-coin',
    users: 'bi-people',
    publicPortal: 'bi-globe2',
  },

  // ------------------------------------------------------------------
  // Dashboard stat cards
  // ------------------------------------------------------------------
  stats: {
    sales: 'bi-cash-coin',
    totalOrders: 'bi-bag-check',
    activeOrders: 'bi-hourglass-split',
    lowStock: 'bi-exclamation-triangle',
    revenue: 'bi-graph-up-arrow',
    waste: 'bi-graph-down-arrow',
    totalRevenue: 'bi-cash-stack',
    campusStores: 'bi-shop',
    items: 'bi-box',
    inStock: 'bi-check-circle',
    stockValue: 'bi-cash-stack',
    paidOrders: 'bi-receipt',
    averageOrder: 'bi-graph-up',
    totalItems: 'bi-box-seam',
    lowStockItems: 'bi-exclamation-triangle',
    preparing: 'bi-fire',
    ready: 'bi-bag-check',
    completed: 'bi-flag',
    newOrders: 'bi-bell',
  },

  // ------------------------------------------------------------------
  // Layout / header / buttons / misc UI
  // ------------------------------------------------------------------
  ui: {
    // Convenience aliases so older references keep working.
    brandVendor: brandLogos.vendor,
    brandAdmin: brandLogos.admin,
    menu: 'bi-list',
    collapse: 'bi-chevron-left',
    expand: 'bi-chevron-right',
    notifications: 'bi-bell',
    darkMode: 'bi-moon-stars',
    lightMode: 'bi-sun',
    logout: 'bi-box-arrow-right',
    camera: 'bi-camera',
    face: 'bi-camera',
    success: 'bi-check-circle',
    error: 'bi-x-circle',
    warning: 'bi-exclamation-triangle',
    empty: 'bi-inbox',
    close: 'bi-x-lg',
    search: 'bi-search',
    plus: 'bi-plus-lg',
    minus: 'bi-dash-lg',
    trash: 'bi-trash',
    cart: 'bi-cart',
    cash: 'bi-cash',
    gcash: 'bi-phone',
    card: 'bi-credit-card',
    robot: 'bi-robot',
    store: 'bi-shop',
    plate: 'bi-egg-fried',
    download: 'bi-download',
    external: 'bi-box-arrow-up-right',
    arrowRight: 'bi-arrow-right',
    arrowLeft: 'bi-arrow-left',
    caretUp: 'bi-caret-up-fill',
    caretDown: 'bi-caret-down-fill',
    clock: 'bi-clock',
    star: 'bi-star-fill',
    print: 'bi-printer',
    edit: 'bi-pencil-square',
    view: 'bi-eye',
    filter: 'bi-funnel',
    refresh: 'bi-arrow-clockwise',
    refreshSpin: 'bi-arrow-repeat',
  },

  // ------------------------------------------------------------------
  // Auth / account / security
  // ------------------------------------------------------------------
  auth: {
    lock: 'bi-shield-lock',
    key: 'bi-key',
    passwordLock: 'bi-lock',
    eye: 'bi-eye',
    eyeOff: 'bi-eye-slash',
    shield: 'bi-shield-check',
    envelope: 'bi-envelope',
    mailOpen: 'bi-envelope-open',
    send: 'bi-send',
    lightbulb: 'bi-lightbulb',
    smile: 'bi-emoji-smile',
    wave: 'bi-emoji-smile',
    shieldWarning: 'bi-shield-exclamation',
    obstacle: 'bi-cone-striped',
    home: 'bi-house',
    graduation: 'bi-mortarboard',
    school: 'bi-building',
    person: 'bi-person',
    personBadge: 'bi-person-badge',
    detective: 'bi-person-badge',
    sendArrow: 'bi-send-fill',
  },

  // ------------------------------------------------------------------
  // Charts / reports / dashboards
  // ------------------------------------------------------------------
  chart: {
    up: 'bi-graph-up-arrow',
    down: 'bi-graph-down-arrow',
    bar: 'bi-bar-chart',
    trend: 'bi-graph-up',
    medal: 'bi-trophy',
    clipboard: 'bi-clipboard',
    celebrate: 'bi-check2-circle',
  },

  // ------------------------------------------------------------------
  // Customer-facing order status / ratings
  // ------------------------------------------------------------------
  order: {
    pending: 'bi-hourglass-split',
    confirmed: 'bi-check-circle',
    preparing: 'bi-fire',
    ready: 'bi-bag-check',
    delivered: 'bi-box-seam',
    cancelled: 'bi-x-circle',
  },
  rating: {
    1: 'bi-emoji-frown',
    2: 'bi-emoji-neutral',
    3: 'bi-emoji-smile',
    4: 'bi-emoji-smile',
    5: 'bi-emoji-heart-eyes',
  },
}

export default brand
