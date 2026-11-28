import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        // Our dashboard JS files build class names (badges, toasts), so Tailwind must read them too
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Readex Pro', ...defaultTheme.fontFamily.sans],
            },
            // ToGift visual identity
            colors: {
                brand: {
                    DEFAULT: '#800020', // burgundy: primary buttons
                    dark: '#66001A',    // hover
                    rose: '#D45060',    // accents only
                    beige: '#F3E6D5',
                    cream: '#FFF9F2',   // page background
                    border: '#E8DCCD',
                    ink: '#2A1A1E',     // main text
                    muted: '#6B5A5E',   // secondary text
                    gold: '#C9973F',
                    success: '#2E7D5B',
                    error: '#C2410C',
                    ai: '#6D5BD0',
                },
            },
        },
    },

    plugins: [forms],
};
