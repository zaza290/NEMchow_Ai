<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## NEMChow AI

Campus food-ordering platform — Laravel 12 + PHP 8.3 + PostgreSQL + Inertia.js + Vue 3.

Three portals:

| Portal | URL | Role |
| --- | --- | --- |
| Customer | `/dashboard` | `user` / `student` |
| Vendor | `/vendor/login` | `vendor` (legacy `vendor_admin`) |
| Admin | `/admin/login` | `admin` |

### Running locally (Laragon, Windows)

```powershell
c:\laragon\bin\php\php-8.3\php.exe artisan migrate --seed
c:\laragon\bin\php\php-8.3\php.exe artisan storage:link
npm.cmd run dev
```

`php` is not on `PATH` in this environment — always call the Laragon binary by its full path.

**PHP extensions.** In `php.ini` (e.g.
`C:\laragon\bin\php\php-8.3\php.ini`) make sure these are enabled
(uncomment the `extension=` lines) and restart Laragon:

- **Enable `extension=fileinfo` in php.ini** — required by Laravel's `image` /
  `mimes` validation rules. Without it, uploading a menu item, store logo or
  payment proof throws
  `Symfony\Component\Mime\Exception\LogicException: Unable to guess the MIME type as no guessers are available`.
- **Enable `extension=pdo_sqlite` and `extension=sqlite3` in php.ini** — only
  needed to run the test suite, which uses an in-memory SQLite database
  (`phpunit.xml` sets `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`).

**Uploaded images.** Menu photos and store logos are stored on the `public`
disk (`storage/app/public`) and served from `/storage/...`. Run
`php artisan storage:link` once so `public/storage` points at
`storage/app/public`; if the link already exists the command reports
“The [public\storage] link already exists.” and that is fine.

## Deploying on Render

The repository includes a Dockerfile for Render. Before creating a public
service, push the intended application changes to the Git branch Render will
deploy. Do not commit `.env`, credentials, or local database files.

1. Create a PostgreSQL database in Render. Choose a plan with the retention and
   backup behavior your app needs, then use its **internal** connection string
   for the web service.
2. Create a Render **Web Service** connected to the repository, select the
   **Docker** runtime, and set its health check path to `/up`.
3. Add these environment variables to the web service:

   | Variable | Value |
   | --- | --- |
   | `APP_ENV` | `production` |
   | `APP_DEBUG` | `false` |
   | `APP_KEY` | Generate with `php artisan key:generate --show`; save the key in Render and keep it stable. |
   | `APP_URL` | The service's public HTTPS URL (or your custom domain). |
   | `DB_CONNECTION` | `pgsql` |
   | `DB_URL` | The PostgreSQL **internal** connection string from Render. |
   | `SESSION_DRIVER` | `database` |
   | `CACHE_STORE` | `database` |
   | `QUEUE_CONNECTION` | `database` |
   | `FILESYSTEM_DISK` | `public` |
   | `PUBLIC_DISK_DRIVER` | `s3` |

4. Configure durable S3-compatible public image storage (for example, Cloudflare
   R2) in Render's environment settings. Set `AWS_ACCESS_KEY_ID`,
   `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION` (`auto` for R2), `AWS_BUCKET`,
   `AWS_ENDPOINT` (the provider's S3 API endpoint), and `PUBLIC_DISK_URL` (the
   public bucket URL or custom domain used to display uploaded images).
   Keep the access keys private. **Payment-proof uploads currently use this same
   public disk.** Do not enable public reads for a bucket containing real payment
   proofs until those files are moved to private storage; otherwise anyone with
   a proof URL may view it. Use a separate private bucket/disk for proofs before
   accepting real proof uploads in production.
5. Register the production Google OAuth callback in the Google Cloud
   **Web application** client as `https://<your-domain>/auth/google/callback`,
   then set `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, and
   `GOOGLE_REDIRECT_URI` to that exact HTTPS callback in Render.
6. Run `php artisan migrate --force` against the production database using
   Render's pre-deploy command (where available) or a secure one-off command
   connected to that database. Run migrations only; **do not run `db:seed`**:
   the bundled seeders create demo accounts and use default passwords. Create
   the production admin deliberately; if using `AdminSeeder`, first set a
   unique `ADMIN_EMAIL` and strong `ADMIN_PASSWORD` in Render and never use its
   built-in defaults.
7. Add provider credentials only for features you will enable. For AI, set
   `AI_LLM_PROVIDER=cloudflare`, `AI_EMBEDDING_PROVIDER=cloudflare`,
   `CLOUDFLARE_ACCOUNT_ID`, and `CLOUDFLARE_API_TOKEN`. Use production PayMongo
   keys for payments and a real mail provider for verification/password-reset
   email. Keep all credentials in Render's environment settings, not in source
   control or chat.

Keep the same `APP_KEY` across deploys: changing it makes encrypted app data
unreadable. Verify the public home page, Google sign-in, image uploads, and
enabled payment/AI/email flows after deployment. A Render service has not been
created by this guide; deployment still requires connecting your Render
account, choosing database/storage plans, and supplying provider credentials.

### Changing logos and icons

Every brand logo and (menu/stat/empty-state) icon is defined in one file —
`resources/js/config/brand.js` — so you can change them by swapping a file,
without touching any component code.

1. **Put the image file in the app.** Logos go in `public/images/brand/`,
   menu/nav icons in `public/images/icons/`. Transparent PNG or SVG preferred
   (logos ≥ 128×128 px, icons 64×64 px). See `public/images/README.txt` for the
   full list of expected file names.
2. **Point the matching key at it.** Edit `resources/js/config/brand.js` and set
   the value, for example:

   ```js
   export const brand = {
     brand: {
       admin: '/images/brand/logo-admin.png',
       vendor: '/images/brand/logo-vendor.png',
       customer: '/images/brand/logo-customer.png',
       favicon: '/favicon.ico',
     },
     nav: {
       stores: '/images/icons/stores.png',
       orders: '/images/icons/orders.png',
       // ...
     },
   }
   ```

3. **Any value works.** A value may be a Bootstrap Icons class (`'bi-shop'`),
   an image path (`'/images/brand/logo-admin.png'`), a full URL
   (`'https://…'`) or an emoji (`'🍜'`) — `<BrandIcon>` renders the right thing
   automatically.
4. **Rebuild and refresh.** Run `npm run build` (or keep `npm run dev` running)
   and hard-refresh the browser (Ctrl+F5) so the new asset is picked up.

### Vendor test accounts

Created by `database/seeders/VendorSeeder.php`. Each vendor is bound to its own
store and can only ever see that store's data.

| Email | Password | Store |
| --- | --- | --- |
| `vendor1@nemsu.test` | `Vendor@12345` | store 1 |
| `vendor2@nemsu.test` | `Vendor@12345` | store 2 |
| `vendor3@nemsu.test` | `Vendor@12345` | store 3 |

Override the seeded password / count with `VENDOR_SEED_PASSWORD` and
`VENDOR_SEED_COUNT` in `.env`.

> **Change these passwords (and remove the seeding values from `.env`) before
> deploying to any public server.**

### Face recognition (optional)

Face sign-in is opt-in and is used both as an extra registration step and as an
alternative login method. It is implemented in the browser with
[`face-api.js`](https://github.com/justadudewhohacks/face-api.js); the server
never receives an image.

**Requirements**

- The camera (`getUserMedia`) only works on `http://localhost`, `http://127.0.0.1`
  or an **HTTPS** origin. On any other plain-HTTP host the camera step stays
  unavailable and registration/login falls back to e-mail + password.
- An internet connection on first use, to fetch `face-api.js` and its model
  weights from the CDN. Self-host them and set `FACE_SCRIPT_URL` /
  `FACE_MODELS_URL` to work offline.

**Using your phone camera (no laptop camera)**

A laptop without a camera can use an Android phone over USB. `adb reverse`
forwards the phone's `localhost:8000` to the laptop's dev server, and Chrome
treats `localhost` as a secure origin, so the camera works **without HTTPS**:

1. On the Android phone: enable **Developer options**, then **USB debugging**
   (Settings › About phone › tap **Build number** 7 times, then
   Settings › Developer options › **USB debugging**).
2. Connect the phone to the laptop with a USB cable and tap **“Allow”** on the
   phone's USB debugging prompt.
3. On the laptop, run: `adb reverse tcp:8000 tcp:8000`
   (install Android platform-tools if `adb` is missing).
4. Start the app on the laptop: `php artisan serve --host=127.0.0.1 --port=8000`
5. On the phone's Chrome, open `http://localhost:8000/register`.
   Chrome treats `localhost` as a secure origin, so the phone's camera will work
   without HTTPS.
6. Allow camera access when Chrome asks, then complete the face step on the phone.

The same steps appear in-app on the registration page (open the
“No camera on this laptop? Use your phone camera” panel on the face step).

> **Camera requires `localhost`, `127.0.0.1` or HTTPS.** `getUserMedia()` is
> blocked on any other plain-HTTP origin (e.g. a LAN IP such as
> `http://192.168.x.x:8000`). Use the `adb reverse` steps above, or run the app
> behind HTTPS, to use the phone camera. Without a secure origin the face step
> stays unavailable and registration/login falls back to e-mail + password.
> Set `APP_FACE_ENABLED=false` to hide the face step entirely.

**Privacy**

- Only a numeric descriptor (128 floats) is produced client-side and sent to the
  server. It is stored **encrypted** in `face_profiles` (Laravel `encrypted:array`,
  keyed by `APP_KEY`).
- No raw frame, photo or video is uploaded or persisted.
- Explicit consent is required before the camera opens; users can remove their
  face data at any time from `/face/enroll`.

**Configuration** (`config/face.php` ← `.env`)

| Variable | Default | Meaning |
| --- | --- | --- |
| `APP_FACE_ENABLED` | `true` | Master switch; hides all camera UI when `false` (email + password still works) |
| `FACE_RECOGNITION_ENABLED` | `true` | Legacy alias of the master switch, used when `APP_FACE_ENABLED` is unset |
| `FACE_MATCH_THRESHOLD` | `0.5` | Max Euclidean distance for a match (lower = stricter) |
| `FACE_DESCRIPTOR_LENGTH` | `128` | face-api.js descriptor size |
| `FACE_MAX_FAILED_ATTEMPTS` | `5` | Failed face logins before the profile is locked |

> Changing `APP_KEY` makes every stored face descriptor (and all other encrypted
> columns / sessions) unreadable.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
