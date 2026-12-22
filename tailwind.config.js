import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Barlow', ...defaultTheme.fontFamily.sans],
                display: ['"Barlow Condensed"', 'Barlow', 'Arial Narrow', 'sans-serif'],
            },
            colors: {
                // Palet lewat variabel CSS (lihat app.css): gelap default, terang membalik nilai.
                white: 'rgb(var(--white) / <alpha-value>)',
                gray: { 50: 'rgb(var(--gray-50) / <alpha-value>)', 100: 'rgb(var(--gray-100) / <alpha-value>)', 200: 'rgb(var(--gray-200) / <alpha-value>)', 300: 'rgb(var(--gray-300) / <alpha-value>)', 400: 'rgb(var(--gray-400) / <alpha-value>)', 500: 'rgb(var(--gray-500) / <alpha-value>)', 600: 'rgb(var(--gray-600) / <alpha-value>)', 700: 'rgb(var(--gray-700) / <alpha-value>)', 800: 'rgb(var(--gray-800) / <alpha-value>)', 900: 'rgb(var(--gray-900) / <alpha-value>)', 950: 'rgb(var(--gray-950) / <alpha-value>)' },
                brand: { 50: 'rgb(var(--brand-50) / <alpha-value>)', 100: 'rgb(var(--brand-100) / <alpha-value>)', 200: 'rgb(var(--brand-200) / <alpha-value>)', 300: 'rgb(var(--brand-300) / <alpha-value>)', 400: 'rgb(var(--brand-400) / <alpha-value>)', 500: 'rgb(var(--brand-500) / <alpha-value>)', 600: 'rgb(var(--brand-600) / <alpha-value>)', 700: 'rgb(var(--brand-700) / <alpha-value>)', 800: 'rgb(var(--brand-800) / <alpha-value>)', 900: 'rgb(var(--brand-900) / <alpha-value>)' },
                warn: { 200: 'rgb(var(--warn-200) / <alpha-value>)', 300: 'rgb(var(--warn-300) / <alpha-value>)', 400: 'rgb(var(--warn-400) / <alpha-value>)', 500: 'rgb(var(--warn-500) / <alpha-value>)' },
            },
            boxShadow: {
                glow: '0 0 0 1px rgb(210 169 90 / .35), 0 10px 40px -12px rgb(210 169 90 / .45)',
                card: '0 1px 0 0 rgb(255 255 255 / .05) inset, 0 20px 40px -24px rgb(0 0 0 / .75)',
                soft: '0 10px 30px -12px rgb(0 0 0 / .6)',
            },
            borderRadius: { '2xl': '1.25rem', '3xl': '1.75rem', '4xl': '2.25rem' },
            maxWidth: { page: '78rem' },
            keyframes: { swapfade: { '0%, 42%': { opacity: '0' }, '50%, 92%': { opacity: '1' }, '100%': { opacity: '0' } } },
            animation: { swapfade: 'swapfade 2.6s ease-in-out infinite' },
        },
    },

    plugins: [forms],
};
