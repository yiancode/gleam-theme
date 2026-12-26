/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './templates/**/*.php',
    './src/**/*.php',
    './assets/src/**/*.{ts,js,css}',
  ],
  darkMode: 'class',
  theme: {
    extend: {
      colors: {
        surface: 'oklch(var(--doip-surface) / <alpha-value>)',
        ink: 'oklch(var(--doip-ink) / <alpha-value>)',
        muted: 'oklch(var(--doip-muted) / <alpha-value>)',
        accent: 'oklch(var(--doip-accent) / <alpha-value>)',
        'accent-soft': 'oklch(var(--doip-accent-soft) / <alpha-value>)',
      },
      fontFamily: {
        sans: ['var(--doip-font-sans)', 'system-ui', 'sans-serif'],
        mono: ['var(--doip-font-mono)', 'ui-monospace', 'monospace'],
      },
      borderRadius: {
        card: 'var(--doip-radius-card)',
      },
      boxShadow: {
        card: 'var(--doip-shadow-card)',
      },
      transitionTimingFunction: {
        'out-expo': 'cubic-bezier(0.16, 1, 0.3, 1)',
      },
    },
  },
  plugins: [],
};
