import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/css/**/*.css',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                tactical: ['Rajdhani', ...defaultTheme.fontFamily.sans],
                mono: ['JetBrains Mono', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                gc: {
                    bg: 'rgb(15 19 24 / <alpha-value>)',
                    s0: 'rgb(15 19 24 / <alpha-value>)',
                    s1: 'rgb(21 27 34 / <alpha-value>)',
                    s2: 'rgb(27 36 48 / <alpha-value>)',
                    s3: 'rgb(36 48 65 / <alpha-value>)',
                    surface: 'rgb(21 27 34 / <alpha-value>)',
                    panel: 'rgb(27 36 48 / <alpha-value>)',
                    steel: 'rgb(36 48 65 / <alpha-value>)',
                    border: 'rgb(47 60 79 / <alpha-value>)',
                    text: 'rgb(219 228 238 / <alpha-value>)',
                    secondary: 'rgb(147 164 184 / <alpha-value>)',
                    muted: 'rgb(100 116 139 / <alpha-value>)',
                    accent: 'rgb(53 194 209 / <alpha-value>)',
                    'accent-hover': 'rgb(89 214 227 / <alpha-value>)',
                    cyan: 'rgb(53 194 209 / <alpha-value>)',
                    teal: 'rgb(53 194 209 / <alpha-value>)',
                    glow: 'rgb(53 194 209 / <alpha-value>)',
                    success: 'rgb(92 191 122 / <alpha-value>)',
                    green: 'rgb(92 191 122 / <alpha-value>)',
                    warning: 'rgb(227 169 75 / <alpha-value>)',
                    amber: 'rgb(227 169 75 / <alpha-value>)',
                    danger: 'rgb(217 106 106 / <alpha-value>)',
                },
            },
            boxShadow: {
                'gc-inset': 'var(--gc-shadow-inset)',
                'gc-panel': 'var(--gc-shadow-panel)',
                'gc-accent': 'var(--gc-shadow-accent)',
                'gc-glow': '0 0 12px rgba(53, 194, 209, 0.08)',
            },
            borderRadius: {
                gc: 'var(--gc-radius)',
                'gc-sm': 'var(--gc-radius-sm)',
                'gc-md': 'var(--gc-radius-md)',
            },
        },
    },

    plugins: [forms],
};
