import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontSize: Object.fromEntries(
                Object.entries(defaultTheme.fontSize).map(([size, [fontSize, { lineHeight }]]) => [
                    size,
                    [`var(--bbm-text-${size}, ${fontSize})`, { lineHeight: `var(--bbm-leading-${size}, ${lineHeight})` }],
                ]),
            ),
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                inter: ['Inter', ...defaultTheme.fontFamily.sans],
                outfit: ['Outfit', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                primary: '#4338ca', // Indigo from app layout, kept just in case
                secondary: '#64748B',
                dark: '#0f172a',
                'brand-primary': '#0062ff',
                'brand-dark': '#0a0a0b',
            },
            animation: {
                float: 'float 3s ease-in-out infinite',
            },
            keyframes: {
                float: {
                    '0%, 100%': { transform: 'translateY(0)' },
                    '50%': { transform: 'translateY(-10px)' },
                },
            },
        },
    },

    plugins: [forms({ strategy: 'class' })],
};
