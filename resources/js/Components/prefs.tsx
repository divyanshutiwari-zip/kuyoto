import { router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { applyTheme, currentMode, Mode } from '@/lib/theme';
import { cx } from '@/lib/format';
import { I } from './ui';

export function ThemeToggle({ className }: { className?: string }) {
  const [mode, setMode] = useState<Mode>('system');
  useEffect(() => setMode(currentMode()), []);
  const next: Record<Mode, Mode> = { dark: 'light', light: 'system', system: 'dark' };
  const icon = { dark: 'moon', light: 'sun', system: 'circle-half-stroke' }[mode];
  return <button type="button" className={cx('btn-icon', className)} aria-label={`Theme: ${mode}`} title={`Theme: ${mode}`}
    onClick={() => { const m = next[mode]; setMode(m); applyTheme(m); }}><I n={icon} /></button>;
}

const SHORT: Record<string, string> = { en: 'EN', hing: 'Hinglish', hi: 'हिं', bho: 'भोज', mr: 'मरा', bn: 'বাং', ta: 'தமி', te: 'తెలు', gu: 'ગુજ' };

/** Language menu: English · Hinglish · हिन्दी (+ any other language switched on in Superadmin). */
export function LangSwitch({ className, up }: { className?: string; up?: boolean }) {
  const { app } = usePage().props as any;
  const [open, setOpen] = useState(false);
  const codes = Object.keys(app.locales || {});
  useEffect(() => { if (!open) return; const close = () => setOpen(false); const t = setTimeout(() => document.addEventListener('click', close), 0); return () => { clearTimeout(t); document.removeEventListener('click', close); }; }, [open]);
  if (codes.length < 2) return null;
  return <div className={cx('relative', className)}>
    <button type="button" onClick={() => setOpen(!open)} className="inline-flex items-center h-10 rounded-full px-3 gap-1.5 text-sm font-semibold hover:bg-surface2 transition" aria-haspopup="menu" aria-expanded={open} aria-label="Language">
      <I n="language" className="text-[15px]" /><span>{SHORT[app.locale] ?? app.locale.toUpperCase()}</span>
    </button>
    {open && <div role="menu" className={cx('absolute right-0 z-[60] min-w-[170px] rounded-md border border-line bg-elevated shadow-lg p-1.5', up ? 'bottom-full mb-2' : 'top-full mt-2')}>
      {codes.map((c) => <a key={c} role="menuitem" href={`/lang/${c}`} lang={c === 'hing' ? 'hi-Latn' : c}
        className={cx('flex items-center justify-between gap-3 rounded-sm px-3 py-2.5 text-sm hover:bg-surface2', c === app.locale && 'font-semibold text-brandink')}>
        <span>{app.locales[c]}</span>{c === app.locale && <I n="check" className="text-xs" />}</a>)}
    </div>}
  </div>;
}

/** Apply a logged-in user's saved theme/accent once. */
export function useUserTheme(user?: { theme?: string; accent?: string } | null) {
  useEffect(() => {
    if (!user) return;
    const saved = currentMode();
    applyTheme((user.theme as Mode) || saved, user.accent);
  }, [user?.theme, user?.accent]);
}

export const go = (url: string) => router.visit(url);
