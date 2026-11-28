/**
 * Live notifications for logged-in brands & creators.
 *  1) Polls /pulse every ~20 s while the tab is visible (90 s when hidden). The server answers from cache
 *     when nothing changed, so this costs almost nothing.
 *  2) New items → in-app toast + bell count. If the tab is in the background and the person allowed
 *     notifications, a system notification is shown too.
 *  3) Browser push (works even when Kuyoto is closed) via the service worker + VAPID key.
 */
import { router } from '@inertiajs/react';
import { api } from './http';

export type LiveItem = { id: string; title: string; body: string; url?: string | null; ts: string; event: string };
type State = { unread: number; toasts: LiveItem[] };

let state: State = { unread: 0, toasts: [] };
const subs = new Set<() => void>();
const emit = () => subs.forEach((f) => f());
export const liveStore = {
  subscribe(f: () => void) { subs.add(f); return () => subs.delete(f); },
  get: () => state,
  dismiss(id: string) { state = { ...state, toasts: state.toasts.filter((t) => t.id !== id) }; emit(); },
};

let timer: any = null;
let base = '';
let v = 0;
let after: string | null = null;
let busy = false;

export function startLive(area: 'brand' | 'creator', initialV: number, unread: number) {
  if (typeof window === 'undefined') return;
  const nextBase = area === 'creator' ? '/creator' : '/app';
  if (base === nextBase && timer) { state = { ...state, unread }; emit(); return; }
  stopLive();
  base = nextBase; v = initialV; after = String(Date.now() / 1000); state = { unread, toasts: [] }; emit();
  const loop = () => { timer = setTimeout(async () => { await tick(); loop(); }, document.hidden ? 90000 : 20000); };
  loop();
  document.addEventListener('visibilitychange', onVisible);
  window.addEventListener('online', onVisible);
}

export function stopLive() {
  if (timer) clearTimeout(timer);
  timer = null;
  document.removeEventListener('visibilitychange', onVisible);
  window.removeEventListener('online', onVisible);
}

function onVisible() { if (!document.hidden) tick(); }

async function tick() {
  if (busy || !base || !navigator.onLine) return;
  busy = true;
  try {
    const res: any = await api(`${base}/pulse?v=${v}${after ? `&after=${encodeURIComponent(after)}` : ''}`);
    if (res.same) return;
    v = res.v;
    const fresh: LiveItem[] = (res.items || []).filter((i: LiveItem) => !after || Number(i.ts) > Number(after));
    if (res.latest) after = res.latest;
    state = { unread: res.unread ?? state.unread, toasts: [...fresh.slice(0, 3), ...state.toasts].slice(0, 3) };
    emit();
    fresh.forEach((i) => setTimeout(() => liveStore.dismiss(i.id), 7000));
    if (fresh.length && document.hidden) systemNotify(fresh[0]);
    // Refresh numbers on the open page (bookings, chat list…) without a full reload.
    if (fresh.length) router.reload({ only: ['auth'] });
  } catch { /* offline or logged out — try again next tick */ } finally { busy = false; }
}

async function systemNotify(i: LiveItem) {
  try {
    if (!('Notification' in window) || Notification.permission !== 'granted') return;
    const reg = await navigator.serviceWorker?.getRegistration();
    if (reg && (await reg.pushManager?.getSubscription())) return; // real push already delivers it
    const opts = { body: i.body, icon: '/android-chrome-192.png', badge: '/favicon-32.png', tag: i.event, data: { url: i.url || '/' } };
    if (reg) reg.showNotification(i.title, opts); else new Notification(i.title, opts);
  } catch { /* ignore */ }
}

// ---------------- Browser push ----------------

export function pushSupported() {
  return typeof window !== 'undefined' && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
}

export function permission(): NotificationPermission | 'unsupported' {
  return pushSupported() ? Notification.permission : 'unsupported';
}

const b64ToBytes = (s: string) => {
  const raw = atob((s + '='.repeat((4 - (s.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/'));
  return Uint8Array.from(raw, (c) => c.charCodeAt(0));
};

/** Asks permission (must be called from a click) and registers this browser for push. */
export async function enablePush(area: 'brand' | 'creator', vapid: string | null): Promise<'on' | 'denied' | 'unsupported' | 'error'> {
  if (!pushSupported()) {
    if (typeof window !== 'undefined' && 'Notification' in window) {
      const p = await Notification.requestPermission();
      return p === 'granted' ? 'on' : 'denied';
    }
    return 'unsupported';
  }
  const p = await Notification.requestPermission();
  if (p !== 'granted') return 'denied';
  if (!vapid) return 'on';
  try {
    const reg = (await navigator.serviceWorker.getRegistration()) ?? (await navigator.serviceWorker.register('/sw.js'));
    await navigator.serviceWorker.ready;
    let sub = await reg.pushManager.getSubscription();
    if (!sub) sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64ToBytes(vapid) });
    await api(`${area === 'creator' ? '/creator' : '/app'}/push/subscribe`, { body: sub.toJSON() });
    return 'on';
  } catch {
    return 'error';
  }
}

export async function disablePush(area: 'brand' | 'creator') {
  try {
    const reg = await navigator.serviceWorker?.getRegistration();
    const sub = await reg?.pushManager?.getSubscription();
    await api(`${area === 'creator' ? '/creator' : '/app'}/push/unsubscribe`, { body: { endpoint: sub?.endpoint } });
    await sub?.unsubscribe();
  } catch { /* ignore */ }
}
