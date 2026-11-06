import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography'

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                ivory: "var(--ivory)",
                sand: "var(--sand)",
                beige: "var(--beige)",
                charcoal: "var(--charcoal)",
                ink: "var(--ink)",
                gold: "var(--gold)",

                background: "var(--background)",
                foreground: "var(--foreground)",
                border: "var(--border)",
                muted: "var(--muted)",
            },

            fontFamily: {
                display: ['Cormorant Garamond', 'serif'],
                sans: ['Jost', 'sans-serif'],
            },
        },
    },

    plugins: [
        typography,forms,
    ],
};
