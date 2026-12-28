import { readFileSync } from 'node:fs';

/**
 * Brand colours are CSS variables (rgb channels) so each company's palette can be swapped at
 * runtime by layouts/app.blade.php, while the defaults reproduce the ZamSmart navy/accent theme.
 * The same theme file feeds the CDN fallback in partials/frontend-assets.blade.php.
 */
const theme = JSON.parse(readFileSync(new URL('./resources/css/tailwind-theme.json', import.meta.url), 'utf8'));

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/**/*.php',
        './config/**/*.php',
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
    ],
    theme: { extend: theme },
    plugins: [],
};
