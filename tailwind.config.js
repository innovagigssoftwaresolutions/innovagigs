import preset from './vendor/laravel/flux/preset';
import forms from '@tailwindcss/forms';
import flowbite from 'flowbite/plugin';

export default {
    presets: [preset],

    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
        './resources/**/*.ts',

        './storage/framework/views/*.php',

        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/livewire/**/*.blade.php',

        './node_modules/flowbite/**/*.js',
    ],

    theme: {
        extend: {
            colors: {
                // Flowbite default blue palette
                blue: {
                    50: '#eff6ff',
                    100: '#dbeafe',
                    200: '#bfdbfe',
                    300: '#93c5fd',
                    400: '#60a5fa',
                    500: '#3b82f6',
                    600: '#2563eb',
                    700: '#1d4ed8',
                    800: '#1e40af',
                    900: '#1e3a8a',
                },
            },

            borderRadius: {
                lg: '0.5rem',
                xl: '0.75rem',
                '2xl': '1rem',
            },

            boxShadow: {
                DEFAULT: '0 1px 2px rgba(0,0,0,0.1)',
                md: '0 4px 6px rgba(0,0,0,0.1)',
                lg: '0 10px 15px rgba(0,0,0,0.1)',
            },
        },
    },


    plugins: [
        forms,
        flowbite,
    ],
};
