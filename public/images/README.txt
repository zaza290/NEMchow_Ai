NEMChow AI — brand & icon images
================================

The app currently uses one logo for everything:
public/images/brand/nemchow-logo.png (the blue app-icon tile as a transparent
PNG), with public/images/brand/nemchow-logo-64.png as the favicon. Replace
those files (keep the exact names — Linux is case-sensitive) or change the
paths in resources/js/config/brand.js.

Drop your image files in these two folders, then point the matching key in
resources/js/config/brand.js at the file and run `npm run build`
(or keep `npm run dev` running) and hard-refresh the browser (Ctrl+F5).

Nothing here is required: every value in brand.js already has a working
default (a Bootstrap Icon). Only add a file when you want to replace a
default with your own artwork.

Formats
-------
- Transparent PNG or SVG preferred (SVG works best at any size).
- Logos: minimum 128 x 128 px (square, transparent background).
- Icons: 64 x 64 px.
- Keep the file name lower-case; then reference it as
  '/images/brand/<name>.png' or '/images/icons/<name>.png'.


public/images/brand/   — brand logos (min 128 x 128 px)
------------------------------------------------------
  logo-admin.png      Admin console sidebar + /admin/login
                      -> brand.js: brand.brand.admin
  logo-vendor.png     Vendor console sidebar + /vendor/login
                      -> brand.js: brand.brand.vendor
  logo-customer.png   Customer navbar, /login, /register, /welcome, auth pages
                      -> brand.js: brand.brand.customer
  logo-default.png    Generic logo (Breeze Guest/Authenticated layouts)
                      -> brand.js: brand.brand.default
  favicon.png         Browser tab icon (32 x 32 or 64 x 64)
                      -> brand.js: brand.brand.favicon
                         (also swap public/favicon.ico for non-PNG browsers)


public/images/icons/   — sidebar / navigation menu icons (64 x 64 px)
--------------------------------------------------------------------
  dashboard.png       ->  brand.js: nav.dashboard
  pos.png             ->  brand.js: nav.pos
  orders.png          ->  brand.js: nav.orders
  inventory.png       ->  brand.js: nav.inventory
  menu.png            ->  brand.js: nav.menu
  reports.png         ->  brand.js: nav.reports
  settings.png        ->  brand.js: nav.settings
  profile.png         ->  brand.js: nav.profile
  stores.png          ->  brand.js: nav.stores
  payments.png        ->  brand.js: nav.payments
  income.png          ->  brand.js: nav.income
  users.png           ->  brand.js: nav.users
  public-portal.png   ->  brand.js: nav.publicPortal

You can also give any of these keys a Bootstrap Icons class (e.g. 'bi-shop'),
a full URL (e.g. 'https://cdn.example.com/logo.png') or an emoji, instead of a
local image.
