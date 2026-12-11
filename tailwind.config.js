import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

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
                // Semua paparan guna Poppins
                sans: ['Poppins', ...defaultTheme.fontFamily.sans],
                jakarta: ['Poppins', ...defaultTheme.fontFamily.sans],
                // Jam besar di dashboard mobile (Anton dimuat dalam app.blade.php)
                jam: ['Anton', 'Impact', ...defaultTheme.fontFamily.sans],
            },
            keyframes: {
                slideRight: {
                    '0%': { transform: 'translateX(-50px)', opacity: '0' },
                    '100%': { transform: 'translateX(0)', opacity: '1' },
                }
            },
            animation: {
                'slide-right': 'slideRight 1.5s ease-out forwards',
            }
        },
    },

    plugins: [forms],
};
