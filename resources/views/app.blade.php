<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <!-- Favicon. Primary: the transparent brand logo at
             public/images/brand/nemchow-logo-64.png (keep the exact casing —
             Linux/production is case-sensitive). favicon.ico stays as a
             fallback. Keep in sync with `brand.favicon` in
             resources/js/config/brand.js. -->
        <link rel="icon" href="{{ asset('favicon.ico') }}">
        <link rel="apple-touch-icon" href="{{ asset('favicon.ico') }}">
        <link rel="icon" type="image/png" href="/images/brand/nemchow-logo-64.png">

        <!-- Fonts: Inter (body) + Poppins (headings) — blue university theme -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|poppins:500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @routes
        <script>
            (() => {
                try {
                    const savedTheme = window.localStorage.getItem('theme');
                    const useDarkTheme = savedTheme === 'dark'
                        || (savedTheme !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                    document.documentElement.classList.toggle('dark', useDarkTheme);
                } catch (_) {
                    // Keep the page usable when browser storage is unavailable.
                }
            })();
        </script>
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
