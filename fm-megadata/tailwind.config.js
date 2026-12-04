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
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
                display: ['Inter', ...defaultTheme.fontFamily.sans],
                heading: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Token semantik ala shadcn/ui (nilai di resources/css/app.css, terang + gelap)
                border: 'hsl(var(--border) / <alpha-value>)',
                input: 'hsl(var(--input) / <alpha-value>)',
                ring: 'hsl(var(--ring) / <alpha-value>)',
                background: 'hsl(var(--background) / <alpha-value>)',
                foreground: 'hsl(var(--foreground) / <alpha-value>)',
                primary: {
                    DEFAULT: 'hsl(var(--primary) / <alpha-value>)',
                    foreground: 'hsl(var(--primary-foreground) / <alpha-value>)',
                },
                secondary: {
                    DEFAULT: 'hsl(var(--secondary) / <alpha-value>)',
                    foreground: 'hsl(var(--secondary-foreground) / <alpha-value>)',
                },
                destructive: {
                    DEFAULT: 'hsl(var(--destructive) / <alpha-value>)',
                    foreground: 'hsl(var(--destructive-foreground) / <alpha-value>)',
                },
                muted: {
                    DEFAULT: 'hsl(var(--muted) / <alpha-value>)',
                    foreground: 'hsl(var(--muted-foreground) / <alpha-value>)',
                },
                accent: {
                    DEFAULT: 'hsl(var(--accent) / <alpha-value>)',
                    foreground: 'hsl(var(--accent-foreground) / <alpha-value>)',
                },
                popover: {
                    DEFAULT: 'hsl(var(--popover) / <alpha-value>)',
                    foreground: 'hsl(var(--popover-foreground) / <alpha-value>)',
                },
                card: {
                    DEFAULT: 'hsl(var(--card) / <alpha-value>)',
                    foreground: 'hsl(var(--card-foreground) / <alpha-value>)',
                },
                sidebar: {
                    DEFAULT: 'hsl(var(--sidebar) / <alpha-value>)',
                    foreground: 'hsl(var(--sidebar-foreground) / <alpha-value>)',
                    border: 'hsl(var(--sidebar-border) / <alpha-value>)',
                },
                success: 'hsl(var(--success) / <alpha-value>)',
                warning: 'hsl(var(--warning) / <alpha-value>)',

                // Nama lama (kompatibilitas view): dipetakan ke token baru
                surface: {
                    DEFAULT: 'hsl(var(--background) / <alpha-value>)',
                    light: 'hsl(var(--muted) / <alpha-value>)',
                    dark: 'hsl(var(--accent) / <alpha-value>)',
                },
                // Palet lama yang masih dipakai view dipetakan ke token tema: ikut aksen (white-label),
                // mode gelap, dan kontras yang sudah diperiksa. Jangan menambah pemakaian baru; pakai token.
                brand: {
                    50: 'hsl(var(--primary) / 0.07)',
                    100: 'hsl(var(--primary) / 0.12)',
                    200: 'hsl(var(--primary) / 0.25)',
                    300: 'hsl(var(--primary) / 0.45)',
                    400: 'hsl(var(--primary) / 0.75)',
                    500: 'hsl(var(--primary) / <alpha-value>)',
                    600: 'hsl(var(--primary) / <alpha-value>)',
                    700: 'hsl(var(--primary) / <alpha-value>)',
                    800: 'hsl(var(--primary) / <alpha-value>)',
                    900: 'hsl(var(--primary) / <alpha-value>)',
                    950: 'hsl(var(--primary) / 0.18)',
                },
                rose: {
                    50: 'hsl(var(--destructive) / 0.07)',
                    100: 'hsl(var(--destructive) / 0.12)',
                    200: 'hsl(var(--destructive) / 0.25)',
                    300: 'hsl(var(--destructive) / 0.45)',
                    400: 'hsl(var(--destructive) / 0.75)',
                    500: 'hsl(var(--destructive) / <alpha-value>)',
                    600: 'hsl(var(--destructive) / <alpha-value>)',
                    700: 'hsl(var(--destructive) / <alpha-value>)',
                    800: 'hsl(var(--destructive) / <alpha-value>)',
                    900: 'hsl(var(--destructive) / <alpha-value>)',
                    950: 'hsl(var(--destructive) / 0.18)',
                },
                red: {
                    50: 'hsl(var(--destructive) / 0.07)',
                    100: 'hsl(var(--destructive) / 0.12)',
                    200: 'hsl(var(--destructive) / 0.25)',
                    300: 'hsl(var(--destructive) / 0.45)',
                    400: 'hsl(var(--destructive) / 0.75)',
                    500: 'hsl(var(--destructive) / <alpha-value>)',
                    600: 'hsl(var(--destructive) / <alpha-value>)',
                    700: 'hsl(var(--destructive) / <alpha-value>)',
                    800: 'hsl(var(--destructive) / <alpha-value>)',
                    900: 'hsl(var(--destructive) / <alpha-value>)',
                    950: 'hsl(var(--destructive) / 0.18)',
                },
                emerald: {
                    50: 'hsl(var(--success) / 0.07)',
                    100: 'hsl(var(--success) / 0.12)',
                    200: 'hsl(var(--success) / 0.25)',
                    300: 'hsl(var(--success) / 0.45)',
                    400: 'hsl(var(--success) / 0.75)',
                    500: 'hsl(var(--success) / <alpha-value>)',
                    600: 'hsl(var(--success) / <alpha-value>)',
                    700: 'hsl(var(--success) / <alpha-value>)',
                    800: 'hsl(var(--success) / <alpha-value>)',
                    900: 'hsl(var(--success) / <alpha-value>)',
                    950: 'hsl(var(--success) / 0.18)',
                },
                green: {
                    50: 'hsl(var(--success) / 0.07)',
                    100: 'hsl(var(--success) / 0.12)',
                    200: 'hsl(var(--success) / 0.25)',
                    300: 'hsl(var(--success) / 0.45)',
                    400: 'hsl(var(--success) / 0.75)',
                    500: 'hsl(var(--success) / <alpha-value>)',
                    600: 'hsl(var(--success) / <alpha-value>)',
                    700: 'hsl(var(--success) / <alpha-value>)',
                    800: 'hsl(var(--success) / <alpha-value>)',
                    900: 'hsl(var(--success) / <alpha-value>)',
                    950: 'hsl(var(--success) / 0.18)',
                },
                amber: {
                    50: 'hsl(var(--warning) / 0.07)',
                    100: 'hsl(var(--warning) / 0.12)',
                    200: 'hsl(var(--warning) / 0.25)',
                    300: 'hsl(var(--warning) / 0.45)',
                    400: 'hsl(var(--warning) / 0.75)',
                    500: 'hsl(var(--warning) / <alpha-value>)',
                    600: 'hsl(var(--warning) / <alpha-value>)',
                    700: 'hsl(var(--warning) / <alpha-value>)',
                    800: 'hsl(var(--warning) / <alpha-value>)',
                    900: 'hsl(var(--warning) / <alpha-value>)',
                    950: 'hsl(var(--warning) / 0.18)',
                },
                slate: {
                    50: 'hsl(var(--muted) / 0.5)',
                    100: 'hsl(var(--border) / 0.7)',
                    200: 'hsl(var(--border) / <alpha-value>)',
                    300: 'hsl(var(--input) / <alpha-value>)',
                    400: 'hsl(var(--muted-foreground) / <alpha-value>)',
                    500: 'hsl(var(--muted-foreground) / <alpha-value>)',
                    600: 'hsl(var(--muted-foreground) / <alpha-value>)',
                    700: 'hsl(var(--foreground) / 0.85)',
                    800: 'hsl(var(--foreground) / <alpha-value>)',
                    900: 'hsl(var(--foreground) / <alpha-value>)',
                },
                debit: '#047857',
                credit: '#BE123C',
            },
            borderRadius: {
                lg: 'var(--radius)',
                md: 'calc(var(--radius) - 2px)',
                sm: 'calc(var(--radius) - 4px)',
            },
            // Bayangan neumorfik (sorot kiri-atas + bayangan kanan-bawah), nilai dari token CSS.
            boxShadow: {
                card: '-3px -3px 8px hsl(var(--neu-hi) / 0.9), 4px 5px 10px hsl(var(--neu-lo) / 0.4)',
                'card-lg': '-6px -6px 16px hsl(var(--neu-hi) / 0.85), 8px 10px 22px hsl(var(--neu-lo) / 0.38)',
                brand: '0 8px 18px -6px hsl(var(--primary) / 0.55)',
                inset: 'inset 2px 2px 6px hsl(var(--neu-lo) / 0.45), inset -2px -2px 6px hsl(var(--neu-hi) / 0.9)',
            },
        },
    },

    plugins: [forms],

    darkMode: 'class',
};
