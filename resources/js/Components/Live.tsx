import { Link, usePage } from '@inertiajs/react';
import { useEffect, useState, useSyncExternalStore } from 'react';
import { I } from '@/Components/ui';
import { useT } from '@/lib/i18n';
import { enablePush, liveStore, permission, startLive } from '@/lib/live';

const ls = { get: (k: string) => { try { return localStorage.getItem(k); } catch { return null; } }, set: (k: string, v: string) => { try { localStorage.setItem(k, v); } catch { /* private mode */ } } };

/** Starts polling for the logged-in person and returns the live unread count. */
export function useLive(area: 'brand' | 'creator', me: any): number {
  const s = useSyncExternalStore(liveStore.subscribe, liveStore.get, liveStore.get);
  useEffect(() => { if (me) startLive(area, Number(me.pulse ?? 1), Number(me.unread ?? 0)); }, [area, me?.id]);
  useEffect(() => { if (me) liveStore.get().unread !== me.unread && startLive(area, Number(me.pulse ?? 1), Number(me.unread ?? 0)); }, [me?.unread]);
  return s.unread;
}

/** Slide-in cards for new notifications (booking request, message, payment…). */
export function LiveToasts() {
  const s = useSyncExternalStore(liveStore.subscribe, liveStore.get, liveStore.get);
  if (!s.toasts.length) return null;
  return <div className="fixed z-toast inset-x-3 top-[72px] sm:left-auto sm:right-5 sm:w-[380px] space-y-2 pointer-events-none" aria-live="polite">
    {s.toasts.map((n) => <div key={n.id} className="pointer-events-auto card p-3.5 pr-2 shadow-lg flex gap-3 items-start toast-in border-l-4 border-l-brand">
      <span className="size-9 shrink-0 grid place-items-center rounded-full bg-brand/15 text-brandink"><I n={icon(n.event)} /></span>
      <Link href={n.url || '#'} onClick={() => liveStore.dismiss(n.id)} className="min-w-0 flex-1">
        <div className="font-semibold text-sm leading-snug">{n.title}</div>
        {n.body && <div className="text-xs text-muted mt-0.5 line-clamp-2">{n.body}</div>}
      </Link>
      <button onClick={() => liveStore.dismiss(n.id)} className="btn-icon size-8 shrink-0" aria-label="Close"><I n="xmark" /></button>
    </div>)}
  </div>;
}

const icon = (e: string) => e.startsWith('chat') ? 'comments' : e.includes('pay') || e.includes('payout') || e.includes('wallet') ? 'indian-rupee-sign'
  : e.startsWith('booking') ? 'calendar-check' : e.startsWith('campaign') ? 'bullhorn' : e.startsWith('interest') ? 'wand-magic-sparkles' : e.startsWith('strike') ? 'triangle-exclamation' : 'bell';

/** Friendly "turn on notifications" card — the browser's own prompt only opens after a tap (never on page load). */
export function NotifyPrompt({ area }: { area: 'brand' | 'creator' }) {
  const t = useT();
  const { app } = usePage().props as any;
  const [show, setShow] = useState(false);
  const [state, setState] = useState<string>('');
  const { url } = usePage();
  const onboarding = /onboarding/.test(url);
  useEffect(() => {
    if (onboarding) return;
    const p = permission();
    const snoozed = Number(ls.get('ky_notify_snooze') || 0) > Date.now();
    if (p === 'default' && !snoozed) { const id = setTimeout(() => setShow(true), 2500); return () => clearTimeout(id); }
    // Already allowed earlier but this browser isn't registered for push yet → register silently.
    // Already allowed → (re)register this browser once per visit (covers rotated keys and new logins on a shared device).
    let done = false; try { done = sessionStorage.getItem('ky_push_' + area) === '1'; } catch { /* ignore */ }
    if (p === 'granted' && app?.push_key && !done) enablePush(area, app.push_key).then((r) => { if (r === 'on') try { sessionStorage.setItem('ky_push_' + area, '1'); } catch { /* ignore */ } });
  }, [onboarding]);
  if (!show || onboarding) return null;
  const later = () => { ls.set('ky_notify_snooze', String(Date.now() + 5 * 864e5)); setShow(false); };
  const on = async () => {
    setState('busy');
    const r = await enablePush(area, app?.push_key ?? null);
    if (r === 'on') { try { sessionStorage.setItem('ky_push_' + area, '1'); } catch { /* ignore */ } setShow(false); } else setState(r);
  };
  return <div className="fixed inset-x-3 bottom-[84px] lg:bottom-5 lg:left-auto lg:right-5 lg:w-[380px] z-40 card p-4 shadow-lg" role="dialog" aria-label={t('notif.enable', 'Turn on notifications')}>
    <div className="flex gap-3">
      <span className="size-11 shrink-0 grid place-items-center rounded-full bg-brand text-onbrand text-lg"><I n="bell" /></span>
      <div className="min-w-0">
        <div className="font-semibold">{t('notif.enable', 'Turn on notifications')}</div>
        <p className="text-sm text-muted mt-0.5">{area === 'creator'
          ? t('notif.enable_creator', 'Know the moment a brand sends a booking, a message or a payment — even when Kuyoto is closed.')
          : t('notif.enable_brand', 'Get creator replies, delivery updates and new creators in your city — even when Kuyoto is closed.')}</p>
        {state === 'denied' && <p className="text-xs text-danger mt-2">{t('notif.blocked', 'Notifications are blocked in this browser. Allow them from the lock icon in the address bar.')}</p>}
        {state === 'error' && <p className="text-xs text-danger mt-2">{t('notif.error', 'Could not switch on push here. In-app alerts will still work.')}</p>}
        <div className="mt-3 flex gap-2">
          <button className="btn btn-primary btn-sm" onClick={on} disabled={state === 'busy'}>{state === 'busy' ? <I n="spinner" className="fa-spin" /> : <I n="bell" />}{t('notif.allow', 'Allow')}</button>
          <button className="btn btn-ghost btn-sm" onClick={later}>{t('notif.later', 'Later')}</button>
        </div>
      </div>
    </div>
  </div>;
}
