export type Mode = 'light' | 'dark' | 'system';
export function applyTheme(mode: Mode, accent?: string | null) {
  const d = document.documentElement;
  const resolved = mode === 'system' ? (matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark') : mode;
  d.dataset.theme = resolved;
  try { localStorage.setItem('kuyoto-theme', mode); } catch {}
  document.cookie = `kuyoto_theme=${mode};path=/;max-age=31536000;samesite=lax`;
  if (accent && /^#[0-9a-f]{6}$/i.test(accent)) {
    const n = parseInt(accent.slice(1), 16);
    d.style.setProperty('--brand', `${(n >> 16) & 255} ${(n >> 8) & 255} ${n & 255}`);
    d.style.setProperty('--brand-text', `${(n >> 16) & 255} ${(n >> 8) & 255} ${n & 255}`);
  }
}
export const currentMode = (): Mode => { try { return (localStorage.getItem('kuyoto-theme') as Mode) || 'system'; } catch { return 'system'; } };
