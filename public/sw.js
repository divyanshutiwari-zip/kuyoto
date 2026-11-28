/* Kuyoto service worker — makes the site installable and shows a friendly page when offline.
   It never caches private pages or API answers; only built assets (which have unique names). */
const VERSION = 'kuyoto-v2';
const OFFLINE = '/offline.html';

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(VERSION).then((c) => c.addAll([OFFLINE, '/favicon.svg'])).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  if (url.pathname.startsWith('/build/assets/')) {
    e.respondWith(caches.open(VERSION).then(async (c) => {
      const hit = await c.match(req);
      if (hit) return hit;
      const res = await fetch(req);
      if (res.ok) c.put(req, res.clone());
      return res;
    }));
    return;
  }
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match(OFFLINE)));
  }
});

self.addEventListener('push', (e) => {
  let d = {};
  try { d = e.data ? e.data.json() : {}; } catch (_) { d = { title: 'Kuyoto', body: e.data ? e.data.text() : '' }; }
  const opts = {
    body: d.body || '', icon: d.icon || '/android-chrome-192.png', badge: '/favicon-32.png',
    tag: d.tag || undefined, renotify: !!d.tag, vibrate: [80, 40, 80], data: { url: d.url || '/' },
  };
  e.waitUntil(self.registration.showNotification(d.title || 'Kuyoto', opts));
});

// Tap on a notification: focus an open Kuyoto tab (and navigate it) or open a new one.
self.addEventListener('notificationclick', (e) => {
  e.notification.close();
  const target = new URL((e.notification.data && e.notification.data.url) || '/', self.location.origin).href;
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
    for (const c of list) {
      if (c.url.startsWith(self.location.origin) && 'focus' in c) { c.focus(); return c.navigate ? c.navigate(target) : null; }
    }
    return self.clients.openWindow(target);
  }));
});

// If the browser rotates push keys, the app re-registers on the next visit (NotifyPrompt), with CSRF protection.
