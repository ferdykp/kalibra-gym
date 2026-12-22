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
                // "Obsidian": netral hangat, bukan biru-abu
                gray: {
                    50: '#F7F4EE', 100: '#EDE9E1', 200: '#D8D3C8', 300: '#B6B0A3', 400: '#8F897D', 500: '#6C675D',
                    600: '#4C4840', 700: '#34312B', 800: '#25221E', 900: '#191715', 950: '#0E0D0B',
                },
                // "Champagne": emas lembut sebagai satu-satunya aksen
                brand: {
                    50: '#FBF7EC', 100: '#F5EAD0', 200: '#EBD6A2', 300: '#E0C07C', 400: '#D2A95A', 500: '#B98C3E',
                    600: '#946C2C', 700: '#6F5124', 800: '#4C381E', 900: '#33261A',
                },
                // peringatan/nyeri: terakota lembut (bukan merah menyala; docs/05 §6)
                warn: { 200: '#F0C4B8', 300: '#E5A592', 400: '#D9826C', 500: '#C4634D' },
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
