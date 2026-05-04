import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
        './app/**/*.php',
    ],
    darkMode: 'class',
    theme: {
        extend: {
            colors: {
                inteki: {
                    50:  '#eef4ff',
                    100: '#dae6ff',
                    200: '#bcd1ff',
                    300: '#8eb1ff',
                    400: '#5a87ff',
                    500: '#2f5dff',
                    600: '#1a3fe6',
                    700: '#1530b8',
                    800: '#142a93',
                    900: '#0f2070',
                    950: '#0a1547',
                },
                brand: {
                    digital:  '#1a3fe6',
                    printing: '#e25822',
                    invite:   '#9333ea',
                    softshop: '#0ea5e9',
                    microfin: '#16a34a',
                    timeless: '#dc2626',
                },
                surface: {
                    DEFAULT: '#ffffff',
                    muted:   '#f8fafc',
                    border:  '#e5e7eb',
                },
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            boxShadow: {
                card: '0 1px 2px 0 rgb(15 23 42 / 0.04), 0 1px 3px 0 rgb(15 23 42 / 0.06)',
            },
            screens: {
                xs: '480px',
            },
        },
    },
    plugins: [],
};
