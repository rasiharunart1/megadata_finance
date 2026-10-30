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
            },
            colors: {
                // Neumorphic base surface — blue-tinted, harmonized with logo #2683C6
                // Light/dark values driven by CSS variables (--surface-rgb etc., see app.css)
                surface: {
                    DEFAULT: 'rgb(var(--surface-rgb) / <alpha-value>)',
                    light: 'rgb(var(--surface-light-rgb) / <alpha-value>)',
                    dark: 'rgb(var(--surface-dark-rgb) / <alpha-value>)',
                },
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
                // Neumorphism: raised (light top-left, dark bottom-right)
                'neu': '8px 8px 16px #C5D0E2, -8px -8px 16px #FFFFFF',
                'neu-sm': '4px 4px 8px #C5D0E2, -4px -4px 8px #FFFFFF',
                'neu-lg': '12px 12px 24px #BFCBDE, -12px -12px 24px #FFFFFF',
                // Neumorphism: inset (pressed)
                'neu-in': 'inset 4px 4px 8px #C5D0E2, inset -4px -4px 8px #FFFFFF',
                'neu-in-sm': 'inset 2px 2px 5px #C5D0E2, inset -2px -2px 5px #FFFFFF',
                // Brand raised
                'neu-brand': '6px 6px 12px rgba(30,100,150,0.35), -6px -6px 12px rgba(255,255,255,0.85)',
            },
        },
    },

    plugins: [forms],

    darkMode: 'class',
};
