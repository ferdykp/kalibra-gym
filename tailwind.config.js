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
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Skala "ink": abu kebiruan gelap untuk tema premium
                gray: {
                    50: '#F4F6FA', 100: '#E8ECF3', 200: '#CDD4E0', 300: '#A9B3C4', 400: '#8793A8',
                    500: '#667086', 600: '#475066', 700: '#2B3345', 800: '#1B2130', 900: '#12161F', 950: '#0A0D13',
                },
                // Aksen "lime listrik"
                brand: {
                    50: '#F7FDE6', 100: '#EBFABF', 200: '#DBF58A', 300: '#CBF05A', 400: '#BDEA3A', 500: '#A8D81F',
                    600: '#86AE14', 700: '#668414', 800: '#506816', 900: '#445817',
                },
            },
            boxShadow: {
                glow: '0 0 0 1px rgb(189 234 58 / .35), 0 8px 32px -8px rgb(189 234 58 / .35)',
                card: '0 1px 0 0 rgb(255 255 255 / .04) inset, 0 12px 32px -16px rgb(0 0 0 / .6)',
            },
            borderRadius: { '2xl': '1.25rem', '3xl': '1.75rem' },
        },
    },

    plugins: [forms],
};
