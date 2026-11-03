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
                sans: ['"DM Sans"', ...defaultTheme.fontFamily.sans],
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
                display: ['"Space Grotesk"', ...defaultTheme.fontFamily.sans],
                heading: ['"Space Grotesk"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Clean flat surface — page bg light blue-grey, kartu putih
                // Light/dark values driven by CSS variables (--surface-rgb etc., see app.css)
                surface: {
                    DEFAULT: 'rgb(var(--surface-rgb) / <alpha-value>)',
                    light: 'rgb(var(--surface-light-rgb) / <alpha-value>)',
                    dark: 'rgb(var(--surface-dark-rgb) / <alpha-value>)',
                },
                card: 'rgb(var(--card-rgb) / <alpha-value>)',
                // Brand dari logo MEGADATA
                brand: {
                    50: '#EFF7FC',
                    100: '#D9EDF8',
                    200: '#B3D8F0',
                    300: '#7FBCE4',
                    400: '#48A6DC',
                    500: '#2683C6',
                    600: '#217AB8',
                    700: '#1B6FA8',
                    800: '#155685',
                    900: '#0E3D5E',
                    950: '#082A42',
                },
                debit: '#047857',
                credit: '#BE123C',
            },
            boxShadow: {
                // Soft single-direction shadows (clean flat, bukan neumorphic)
                'card': '0 1px 2px rgba(8, 42, 66, 0.06), 0 2px 8px rgba(8, 42, 66, 0.05)',
                'card-lg': '0 1px 2px rgba(8, 42, 66, 0.05), 0 4px 16px rgba(8, 42, 66, 0.07)',
                'brand': '0 1px 2px rgba(33, 119, 184, 0.35), 0 4px 12px rgba(38, 131, 198, 0.25)',
            },
        },
    },

    plugins: [forms],

    darkMode: 'class',
};
