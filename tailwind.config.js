/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Foundation/resources/*.php',
        './resources/views/**/*.php',
        './resources/js/**/*.{js,ts,vue}',
    ],
    theme: {
        extend: {
            fontFamily: {
  sans: ['Poppins', 'system-ui', 'sans-serif'],
  display: ['Poppins', 'sans-serif'],
},
            colors: {
                primary: {
                    DEFAULT: 'rgb(var(--color-primary) / <alpha-value>)',
                    hover: 'rgb(var(--color-primary-hover) / <alpha-value>)',
                },
                main: 'var(--color-text-main)',
                muted: 'var(--color-text-muted)',
                brand: {
                    50: '#eef4ff',
                    100: '#dce8ff',
                    200: '#bcd0ff',
                    500: '#3b6cf6',
                    600: '#2b54d6',
                    700: '#1f40ad',
                }
            }
        },
    },
    plugins: [],
    
};