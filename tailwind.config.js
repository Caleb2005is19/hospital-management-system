import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                medical: {
                    50: '#EEF6FE',
                    100: '#D9EBFC',
                    200: '#B8D9FA',
                    300: '#85BFF5',
                    400: '#4AA0EE',
                    500: '#2184E0',
                    600: '#1976D2', // Primary Medical Blue
                    700: '#1565C0',
                    800: '#12519B',
                    900: '#12447E',
                },
                care: {
                    50: '#E8F7F5',
                    100: '#C5ECE8',
                    200: '#8EDAD2',
                    400: '#26B5A7',
                    500: '#009688', // Secondary Teal
                    600: '#007E72',
                    700: '#00695F',
                    800: '#00514A',
                },
                cyanx: {
                    300: '#80DEEA',
                    400: '#26C6DA', // Soft Cyan Accent
                    500: '#00ACC1',
                    600: '#008B9E',
                },
                hms: {
                    bg: '#F5F8FC',
                    dark: '#0B1220',
                    surface: '#111B2E',
                    elevated: '#17233B',
                    border: '#24324B',
                    success: '#2E7D32',
                    warning: '#ED9C24',
                    danger: '#D32F2F',
                },
            },
            boxShadow: {
                card: '0 1px 2px 0 rgba(15, 23, 42, 0.04), 0 1px 3px 0 rgba(15, 23, 42, 0.06)',
                'card-hover': '0 4px 12px -2px rgba(15, 23, 42, 0.08), 0 2px 4px -2px rgba(15, 23, 42, 0.04)',
            },
        },
    },

    plugins: [forms],
};
