import cq from '@tailwindcss/container-queries';
/** All colors map to CSS variables (DB themes) — never hardcode colors in components. */
const v = (n) => `rgb(var(--${n}) / <alpha-value>)`;
export default {
  content: ['./resources/views/**/*.blade.php', './resources/js/**/*.{ts,tsx}'],
  // Tone utilities are composed at runtime (`bg-${tone}/15`), so keep them in the build.
  safelist: [{ pattern: /^(bg|text|border|ring)-(brand|accent|pop|success|warning|danger|info|muted|surface2)(\/(10|15|20|30))?$/ }],
  darkMode: ['selector', '[data-theme="dark"]'],
  theme: {
    extend: {
      colors: {
        bg: v('bg'), elevated: v('bg-elevated'), surface: v('surface'), surface2: v('surface-2'),
        line: v('border'), linestrong: v('border-strong'),
        ink: v('text'), muted: v('text-muted'), inverse: v('text-inverse'),
        brand: v('brand'), brandhover: v('brand-hover'), brandink: v('brand-text'), onbrand: v('on-brand'),
        accent: v('accent'), pop: v('pop'),
        success: v('success'), warning: v('warning'), danger: v('danger'), info: v('info'),
      },
      fontFamily: { display: 'var(--font-display)', body: 'var(--font-body)', hindi: 'var(--font-hindi)', mono: 'var(--font-mono)' },
      borderRadius: { xs: 'var(--radius-xs)', sm: 'var(--radius-sm)', md: 'var(--radius-md)', lg: 'var(--radius-lg)', xl: 'var(--radius-xl)' },
      boxShadow: { sm: 'var(--shadow-sm)', md: 'var(--shadow-md)', lg: 'var(--shadow-lg)', glow: 'var(--glow)' },
      transitionTimingFunction: { spring: 'cubic-bezier(.34,1.56,.64,1)', out: 'cubic-bezier(.22,1,.36,1)' },
      zIndex: { nav: '40', sheet: '60', modal: '80', toast: '100' },
    },
  },
  plugins: [cq],
};
