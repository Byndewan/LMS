// Tailwind config for the new public site and student area (docs/RENCANA-FULL-DINAMIS.md).
// Colours are CSS variables: the brand colour comes from Site Settings (App\Support\BrandColor)
// and the neutrals switch for dark mode, so views rarely need dark: variants.
const defaultTheme = require('tailwindcss/defaultTheme');

const v = (name) => `rgb(var(--${name}) / <alpha-value>)`;

module.exports = {
    darkMode: 'class',
    content: [
        './resources/views/layouts/site.blade.php',
        './resources/views/layouts/learn.blade.php',
        './resources/views/layouts/focus.blade.php',
        './resources/views/errors/**/*.blade.php',
        './resources/views/components/ui/**/*.blade.php',
        './resources/views/components/site/**/*.blade.php',
        './resources/views/site/**/*.blade.php',
        './resources/views/learn/**/*.blade.php',
        './resources/views/dev/**/*.blade.php',
        './resources/js/site.js',
        './resources/js/site/**/*.js',
    ],
    // <x-ui.button> builds these names from its props, so the scanner cannot see them.
    safelist: ['btn-primary', 'btn-secondary', 'btn-success', 'btn-danger', 'btn-xp', 'btn-sm', 'btn-lg'],
    theme: {
        extend: {
            colors: {
                brand: {
                    DEFAULT: v('brand-primary'),
                    dark: v('brand-dark'),
                    ink: v('brand-ink'),
                    on: v('brand-on'),
                    soft: v('brand-soft'),
                    tint: v('brand-tint'),
                },
                page: v('c-page'),
                surface: v('c-surface'),
                line: v('c-line'),
                ink: { DEFAULT: v('c-ink'), muted: v('c-muted'), faint: v('c-faint') },
                streak: { DEFAULT: '#F76707', ink: v('c-streak-ink') },
                xp: { DEFAULT: '#FFC53D', dark: '#D99A00', ink: v('c-xp-ink') },
                success: { DEFAULT: '#2F9E44', dark: '#237A34', ink: v('c-success-ink'), soft: v('c-success-soft') },
                danger: { DEFAULT: '#E03131', dark: '#A61E1E', ink: v('c-danger-ink'), soft: v('c-danger-soft') },
            },
            fontFamily: {
                sans: ['"Nunito Variable"', 'Nunito', ...defaultTheme.fontFamily.sans],
            },
            borderRadius: {
                xl: '0.875rem',
                '2xl': '1rem',
                '3xl': '1.25rem',
            },
            maxWidth: {
                site: '72.5rem',
            },
        },
    },
    plugins: [require('@tailwindcss/forms')({ strategy: 'class' })],
};
