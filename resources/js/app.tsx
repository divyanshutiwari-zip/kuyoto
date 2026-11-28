import '../css/app.css';
import { createInertiaApp, router } from '@inertiajs/react';
import { createRoot, hydrateRoot } from 'react-dom/client';
import AOS from 'aos';
import { layoutFor } from './Layouts/resolve';
import { setCsrf } from './lib/http';
import { setupPwa } from './Components/InstallPrompt';
import { applyProtect } from './lib/protect';

const pages = import.meta.glob('./Pages/**/*.tsx');

createInertiaApp({
  title: (t) => t,
  resolve: async (name) => {
    const importer = pages[`./Pages/${name}.tsx`] ?? pages['./Pages/Error.tsx'];
    const mod: any = await importer();
    const C = mod.default;
    if (C.layout === undefined) C.layout = layoutFor(name);
    return mod;
  },
  setup({ el, App, props }) {
    setCsrf((props.initialPage.props as any).csrf);
    applyProtect((props.initialPage.props as any).app?.protect ?? null);
    if (!import.meta.env.DEV) setupPwa(!!(props.initialPage.props as any).app?.features?.pwa);
    const app = <App {...props} />;
    if (el.hasChildNodes()) hydrateRoot(el, app); else createRoot(el).render(app);
    requestAnimationFrame(() => AOS.init({ once: true, duration: 600, easing: 'ease-out-cubic', offset: 40, disable: () => matchMedia('(prefers-reduced-motion: reduce)').matches }));
  },
  progress: { color: '#5BE584', showSpinner: false, delay: 180 },
});

// v1.8: animated K loader for slow page changes (Superadmin → Look & feel → "Show K loader").
let loaderTimer: any = null;
let loaderOn = true;
const loaderEl = () => {
  let el = document.getElementById('k-loader');
  if (!el) {
    el = document.createElement('div'); el.id = 'k-loader'; el.setAttribute('role', 'status');
    el.innerHTML = '<svg viewBox="0 0 100 100" width="20" height="20" class="kmark kmark-loop"><rect class="kmark-stem" x="12" y="10" width="18" height="80" rx="9" fill="currentColor"/><path class="kmark-top" d="M40 43L84 16V43Z" fill="#5BE584" stroke="#5BE584" stroke-width="8" stroke-linejoin="round"/><path class="kmark-bot" d="M40 57L84 84V57Z" fill="currentColor" stroke="currentColor" stroke-width="8" stroke-linejoin="round"/></svg><span>Loading…</span>';
    document.body.appendChild(el);
  }
  return el;
};
router.on('start', (e) => {
  if ((e.detail.visit as any).prefetch || !loaderOn) return;
  clearTimeout(loaderTimer); loaderTimer = setTimeout(() => loaderEl().classList.add('on'), 600);
});
router.on('finish', () => { clearTimeout(loaderTimer); document.getElementById('k-loader')?.classList.remove('on'); });

router.on('navigate', (e) => {
  const ui = (e.detail.page.props as any).app?.ui;
  if (ui) { loaderOn = ui.loader !== false; const d = document.documentElement.dataset; d.cards = ui.cards; d.buttons = ui.buttons; d.radius = ui.radius; d.motion = ui.motion; d.logoMotion = ui.logo_motion ? 'on' : 'off'; d.texture = ui.texture ? 'on' : 'off'; }
  setCsrf((e.detail.page.props as any).csrf);
  applyProtect((e.detail.page.props as any).app?.protect ?? null);
  requestAnimationFrame(() => AOS.refreshHard());
});
