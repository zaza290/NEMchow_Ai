
import defaultTheme from 'tailwindcss/defaultTheme.js';
import forms from '@tailwindcss/forms';

/**
 * Blue University theme — central palette.
 * Defined once here and reused for the `brand` palette and for remapping the
 * core `blue` / `indigo` / `slate` / `gray` scales so every existing screen
 * inherits the theme without touching layout or logic.
 *
 * The ramp is the single source of truth for the blue family and mirrors the
 * CSS tokens in resources/css/app.css:
 *   900 = --color-primary       (#1E3A8A) -> white text = 10.4:1  (AA pass)
 *   950 = --color-primary-dark  (#0B2A5B) -> white text = 13.9:1  (AA pass)
 *   500 = --color-primary-light (#3B82F6) -> accents / focus ring (graphics only)
 *   100 = --color-accent        (#DBEAFE) -> soft tints (active menu, badges)
 */
const universityBlue = {
    50: '#EFF6FF',
    100: '#DBEAFE', // Light tint: active nav, badge backgrounds
    200: '#BFDBFE', // Borders / separators
    300: '#93C5FD',
    400: '#60A5FA',
    500: '#3B82F6', // Bright accent: focus rings, highlights
    600: '#2563EB',
    700: '#1D4ED8',
    800: '#1E40AF',
    900: '#1E3A8A', // Primary: sidebar, buttons, links
    950: '#0B2A5B', // Primary dark: hover / pressed states
};

// Same ramp, shifted slightly so blue/indigo stay distinguishable while flat.
const universityIndigo = {
    ...universityBlue,
    600: '#2F6FB0',
    700: '#2D6AA3',
    800: '#255587',
};

const universityNeutral = {
    50: '#F7FAFD',
    100: '#EFF5FB',
    200: '#CFE0EF',
    300: '#C9DDF8',
    400: '#5A6E8A', // Muted text: 5.21:1 on white (AA pass)
    500: '#4A5B70', // Muted text: 6.95:1 on white (AA pass)
    600: '#3E4C61',
    700: '#334A61',
    800: '#24334A', // Body text (near --color-text #1B2A41)
    900: '#1B2A41',
    950: '#111A29',
};

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'Poppins', ...defaultTheme.fontFamily.sans],
                syne: ['Poppins', 'Inter', ...defaultTheme.fontFamily.sans],
                heading: ['Poppins', 'Inter', ...defaultTheme.fontFamily.sans],
                body: ['Inter', 'Poppins', ...defaultTheme.fontFamily.sans],
            },

            colors: {
                // Blue university palette (Primary #0A3D91, Secondary #1E6FD9, Hover #082D6B)
                brand: universityBlue,

                // Remap core scales so existing utility classes adopt the theme.
                blue: universityBlue,
                indigo: universityIndigo,
                slate: universityNeutral,
                gray: universityNeutral,
                // `teal` was used for the "ready" order state — align it with the theme.
                teal: universityBlue,

                food: {
                    DEFAULT: '#F59E0B',
                    soft: '#FEF3C7',
                    text: '#92400E',
                },

                nc: {
                    base: 'var(--color-bg-base)',
                    surface: 'var(--color-bg-surface)',
                    subtle: 'var(--color-bg-subtle)',
                    border: 'var(--color-border)',
                    primary: 'var(--color-text-primary)',
                    secondary: 'var(--color-text-secondary)',
                    muted: 'var(--color-text-muted)',
                    accent: 'var(--color-accent)',
                    'accent-hover': 'var(--color-accent-hover)',
                    'accent-text': 'var(--color-accent-text)',
                    'accent-soft': 'var(--color-accent-soft)',
                    brand: 'var(--color-brand)',
                    'brand-hover': 'var(--color-brand-hover)',
                    'on-accent': 'var(--color-on-accent)',
                    success: 'var(--color-success)',
                    danger: 'var(--color-danger)',
                    warning: 'var(--color-warning)',
                    food: 'var(--color-food)',
                    'food-text': 'var(--color-food-text)',
                    'on-food': 'var(--color-on-food)',
                    focus: 'var(--color-focus)',
                    // Deep-blue navigation surfaces (sidebar / top bar)
                    sidebar: 'var(--color-sidebar-bg)',
                    'sidebar-deep': 'var(--color-sidebar-bg-deep)',
                    'sidebar-text': 'var(--color-sidebar-text)',
                    'sidebar-active': 'var(--color-sidebar-active)',
                    'sidebar-hover': 'var(--color-sidebar-hover)',
                },
            },

            // FLAT DESIGN: every shadow utility is neutralised so no
            // `shadow-*` class can ever paint a shadow. Separation is done with
            // 1px solid borders (see --color-border in resources/css/app.css).
            boxShadow: {
                DEFAULT: 'none',
                none: 'none',
                sm: 'none',
                md: 'none',
                lg: 'none',
                xl: 'none',
                '2xl': 'none',
                inner: 'none',
                premium: 'none',
                '3d': 'none',
                card: 'none',
                'card-hover': 'none',
            },

            keyframes: {
                'slide-up': {
                    from: { transform: 'translateY(100%)' },
                    to: { transform: 'translateY(0)' },
                },
                'slide-in-right': {
                    from: { transform: 'translateX(100%)' },
                    to: { transform: 'translateX(0)' },
                },
                'fade-in': {
                    from: { opacity: '0' },
                    to: { opacity: '1' },
                },
                'bounce-in': {
                    '0%': { transform: 'scale(0.9)', opacity: '0' },
                    '50%': { transform: 'scale(1.05)' },
                    '100%': { transform: 'scale(1)', opacity: '1' },
                },
            },

            animation: {
                'slide-up': 'slide-up 0.4s cubic-bezier(0.16, 1, 0.3, 1)',
                'slide-in-right': 'slide-in-right 0.3s cubic-bezier(0.16, 1, 0.3, 1)',
                'fade-in': 'fade-in 0.2s ease-out',
                'bounce-in': 'bounce-in 0.5s cubic-bezier(0.16, 1, 0.3, 1)',
            },
        },
    },

    plugins: [forms],
};
