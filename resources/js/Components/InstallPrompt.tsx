import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { I } from '@/Components/ui';
import { useT } from '@/lib/i18n';

const get = (k: string) => { try { return localStorage.getItem(k); } catch { return null; } };
const put = (k: string, v: string) => { try { localStorage.setItem(k, v); } catch { /* private mode */ } };

/** Registers the service worker (or removes it when the feature is switched off). Call once at start-up. */
export function setupPwa(enabled: boolean) {
  if (typeof navigator === 'undefined' || !('serviceWorker' in navigator)) return;
  if (enabled) window.addEventListener('load', () => { navigator.serviceWorker.register('/sw.js').catch(() => {}); }, { once: true });
  else navigator.serviceWorker.getRegistrations().then((rs) => rs.forEach((r) => r.unregister())).catch(() => {});
}

/** Small "Install app" bar. Android/desktop Chrome get a real install button; iPhone gets the two-step hint. */
export default function InstallPrompt() {
  const t = useT();
  const { app } = usePage().props as any;
  const [evt, setEvt] = useState<any>(null);
  const [show, setShow] = useState(false);
  const [ios, setIos] = useState(false);
  useEffect(() => {
    if (!app?.features?.pwa || get('ky_install') === 'no') return;
    const standalone = matchMedia('(display-mode: standalone)').matches || (navigator as any).standalone;
    if (standalone) return;
    const visits = Number(get('ky_visits') || 0) + 1;
    put('ky_visits', String(visits));
    const due = visits >= Number(app.pwa_after ?? 2);
    const onPrompt = (e: any) => { e.preventDefault(); setEvt(e); if (due) setShow(true); };
    window.addEventListener('beforeinstallprompt', onPrompt);
    const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent) && !/crios|fxios/i.test(navigator.userAgent);
    if (isIos && due) { setIos(true); setShow(true); }
    return () => window.removeEventListener('beforeinstallprompt', onPrompt);
  }, []);
  if (!show) return null;
  const close = () => { put('ky_install', 'no'); setShow(false); };
  return <div className="fixed inset-x-3 bottom-[84px] lg:bottom-5 lg:left-auto lg:right-5 lg:w-[360px] z-40 card p-3.5 shadow-lg flex items-center gap-3" role="dialog" aria-label={t('pwa.title', 'Install Kuyoto')}>
    <img src="/brand/android-chrome-192.png" alt="" width={44} height={44} className="rounded-md shrink-0" />
    <div className="min-w-0 flex-1"><div className="font-semibold text-sm">{t('pwa.title', 'Install Kuyoto')}</div>
      <div className="text-xs text-muted">{ios ? t('pwa.ios', 'Tap Share, then “Add to Home Screen”.') : t('pwa.text', 'Opens faster, works like an app.')}</div></div>
    {!ios && evt && <button className="btn btn-primary btn-sm shrink-0" onClick={async () => { evt.prompt(); await evt.userChoice.catch(() => null); close(); }}>{t('pwa.install', 'Install')}</button>}
    <button className="btn-icon shrink-0" onClick={close} aria-label={t('common.close', 'Close')}><I n="xmark" /></button>
  </div>;
}
