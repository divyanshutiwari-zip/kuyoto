import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import CreatorCard from '@/Components/CreatorCard';
import { Button, I, Input } from '@/Components/ui';
import { api } from '@/lib/http';
import { useT } from '@/lib/i18n';
import { toast } from '@/lib/swal';
import { getPosition, geoMessage } from '@/lib/geo';
import { CityPicker } from '@/Components/forms';

type Located = { outside?: boolean; message?: string; city: { id: number; name: string; slug: string; state?: string; live: boolean; km: number; votes: number } | null; live_nearby: { name: string; slug: string; km: number; creators: number }[]; creators: any[] };

const readCookie = (): [number, number] | null => {
  const m = typeof document !== 'undefined' ? document.cookie.match(/(?:^|; )kuyoto_geo=([^;]+)/) : null;
  if (!m) return null;
  const [a, b] = decodeURIComponent(m[1]).split(',').map(Number);
  return Number.isFinite(a) && Number.isFinite(b) ? [a, b] : null;
};

/** Ask the browser for the position (only after a tap), then let the server find the nearest city + creators. */
export function useLocate() {
  const t = useT();
  const [state, setState] = useState<'idle' | 'busy' | 'done' | 'denied'>('idle');
  const [data, setData] = useState<Located | null>(null);
  const [why, setWhy] = useState<string | null>(null);
  const send = async (lat: number | null, lng: number | null, accuracy?: number, cityId?: number) => {
    const r: Located = await api('/geo/locate', { body: cityId ? { city_id: cityId } : { lat, lng, accuracy } });
    setData(r); setState('done');
    try { sessionStorage.setItem('ky_loc', JSON.stringify(r)); } catch { /* ignore */ }
    return r;
  };
  const locate = async (): Promise<Located | null> => {
    setState('busy'); setWhy(null);
    try {
      const p = await getPosition(false);
      return await send(p.lat, p.lng, p.accuracy);
    } catch (e) {
      const msg = typeof e === 'string' ? geoMessage(t, e) : t('geo.failed', 'Something went wrong. Pick your city below.');
      setWhy(msg); setState('denied'); return null;
    }
  };
  /** No GPS (PC, http site, blocked) → the person picks their city. */
  const pickCity = async (id: number) => { setState('busy'); try { return await send(null, null, undefined, id); } catch { setState('idle'); return null; } };
  /** Re-use a position remembered on this device (no permission prompt). */
  const restore = async () => {
    try { const s = sessionStorage.getItem('ky_loc'); if (s) { setData(JSON.parse(s)); setState('done'); return; } } catch { /* ignore */ }
    const c = readCookie();
    if (c) { setState('busy'); await send(c[0], c[1]).catch(() => setState('idle')); }
  };
  return { state, data, locate, restore, pickCity, why };
}

/** "Kuyoto isn't here yet" — vote + nearest live cities. */
export function ComingSoonCity({ city, nearby }: { city: { id?: number; name: string; votes?: number }; nearby?: { name: string; slug: string; km: number }[] }) {
  const t = useT();
  const { auth } = usePage().props as any;
  const [votes, setVotes] = useState(city.votes ?? 0);
  const [done, setDone] = useState(false);
  const [contact, setContact] = useState('');
  const [busy, setBusy] = useState(false);
  const vote = async () => {
    setBusy(true);
    try {
      const r: any = await api('/cities/vote', { body: { location_id: city.id, city_name: city.id ? undefined : city.name, contact: contact || undefined, role: auth?.creator ? 'creator' : 'brand' } });
      if (r.live) { router.reload(); return; }
      setVotes(r.votes); setDone(true); toast(r.message, 'success');
    } catch (e: any) { toast(e.message, 'error'); } finally { setBusy(false); }
  };
  const loggedIn = auth?.brand || auth?.creator;
  return <div className="card overflow-hidden">
    <div className="p-5 sm:p-7 relative" style={{ background: 'radial-gradient(120% 120% at 100% 0%, rgb(var(--brand) / .18), transparent 60%)' }}>
      <span className="badge badge-accent"><I n="hourglass-half" />{t('geo.coming_soon', 'Coming soon')}</span>
      <h2 className="font-display text-2xl sm:text-3xl font-extrabold mt-3 leading-tight" style={{ letterSpacing: '-.03em' }}>{t('geo.not_here', 'Kuyoto isn’t live in :city yet', { city: city.name })}</h2>
      <p className="text-muted mt-2 max-w-xl">{t('geo.vote_why', 'We open cities where people ask for us. Vote — when enough people do, we launch and tell you first.')}</p>
      <div className="mt-4 flex items-center gap-3"><span className="font-display text-3xl font-extrabold tabular-nums">{votes}</span><span className="text-sm text-muted leading-tight">{t('geo.votes', 'people want Kuyoto in :city', { city: city.name })}</span></div>
      {done ? <p className="mt-4 inline-flex items-center gap-2 text-brandink font-semibold"><I n="circle-check" />{t('geo.voted', 'Thanks! We will tell you when Kuyoto goes live there.')}</p>
        : <div className="mt-4 flex flex-col sm:flex-row gap-2 max-w-xl">
          {!loggedIn && <Input value={contact} onChange={(e: any) => setContact(e.target.value)} placeholder={t('geo.contact_ph', 'Email or mobile (to tell you) — optional')} className="sm:flex-1" />}
          <Button onClick={vote} loading={busy} icon="hand"><span>{t('geo.vote', 'Vote for :city', { city: city.name })}</span></Button>
        </div>}
    </div>
    {nearby && nearby.length > 0 && <div className="border-t border-line p-4 sm:px-7">
      <div className="text-sm font-semibold mb-2">{t('geo.live_near', 'Live near you right now')}</div>
      <div className="flex flex-wrap gap-2">{nearby.map((n) => <Link key={n.slug} href={`/creators?city=${n.slug}`} className="chip"><I n="location-dot" className="text-pop text-xs" />{n.name}<span className="text-muted text-xs">{Math.round(n.km)} km</span></Link>)}</div>
    </div>}
  </div>;
}

/** Home rail: creators around you (asks for location only when tapped; remembers it on this device). */
export default function NearYou({ className }: { className?: string }) {
  const t = useT();
  const { app } = usePage().props as any;
  const { state, data, locate, restore, pickCity, why } = useLocate();
  useEffect(() => { restore(); }, []);
  if (app?.geo_ask === false) return null;
  const seeAll = (_d: Located) => { const c = readCookie(); return c ? `/creators?sort=near&lat=${c[0]}&lng=${c[1]}` : '/creators'; };
  return <section className={className}>
    <div className="container-k">
      {state !== 'done' || !data ? <div className="card p-4 sm:p-5">
        <div className="flex flex-wrap sm:flex-nowrap items-center gap-4">
        <span className="size-12 shrink-0 grid place-items-center rounded-full bg-pop/15 text-pop text-xl"><I n="location-crosshairs" /></span>
        <div className="flex-1 min-w-0"><div className="font-display font-bold text-lg leading-tight">{t('geo.cta_title', 'Creators near you')}</div>
          <div className="text-sm text-muted">{t('geo.cta_text', 'Share your location once — we’ll show who can shoot for you nearby.')}</div></div>
        <div className="flex flex-col gap-2 shrink-0 w-full sm:w-auto">
          <Button onClick={locate} loading={state === 'busy'} icon="location-arrow">{t('geo.use', 'Use my location')}</Button>
        </div>
        </div>
        {why && <p className="text-sm text-pop mt-3" role="alert"><I n="circle-info" /> {why}</p>}
        <div className="mt-3 flex flex-col sm:flex-row sm:items-center gap-2"><span className="text-sm text-muted shrink-0">{t('geo.or_city', 'Or choose your city:')}</span>
          <CityPicker onChange={(id: any) => id && pickCity(Number(id))} allowSuggest={false} className="sm:w-72" /></div>
      </div>
        : data.outside ? <p className="text-sm text-muted">{data.message}</p>
        : data.city && !data.city.live ? <ComingSoonCity city={data.city} nearby={data.live_nearby} />
        : <div>
          <div className="flex items-end justify-between gap-3 mb-3">
            <div><h2 className="font-display text-2xl font-extrabold leading-tight" style={{ letterSpacing: '-.03em' }}>{t('geo.near_title', 'Near you in :city', { city: data.city?.name ?? '' })}</h2>
              <p className="text-sm text-muted">{t('geo.near_sub', 'Closest creators first')}</p></div>
            <Link href={seeAll(data)} className="text-sm font-semibold text-brandink shrink-0">{t('common.see_all', 'See all')}</Link>
          </div>
          {data.creators.length === 0 ? <p className="text-muted">{t('geo.none_yet', 'No creators here yet — new ones join every day.')}</p>
            : <div className="flex gap-3 overflow-x-auto no-scrollbar snap-x -mx-4 px-4 pb-1">{data.creators.map((c) => <div key={c.id} className="snap-start shrink-0 w-[46%] sm:w-[220px]"><CreatorCard c={c} dense /></div>)}</div>}
        </div>}
    </div>
  </section>;
}

/** Small button for the directory toolbar. */
export function LocateButton({ onLocated }: { onLocated: (lat: number, lng: number, d: Located | null) => void }) {
  const t = useT();
  const [busy, setBusy] = useState(false);
  return <Button variant="outline" icon="location-crosshairs" loading={busy} onClick={async () => {
    setBusy(true);
    try {
      const p = await getPosition(false);
      const d: Located | null = await api('/geo/locate', { body: { lat: p.lat, lng: p.lng, accuracy: p.accuracy } }).catch(() => null);
      onLocated(+p.lat.toFixed(3), +p.lng.toFixed(3), d);
    } catch (e) { toast(geoMessage(t, e), 'info'); } finally { setBusy(false); }
  }} className="flex-1 md:flex-none">{t('geo.near_me', 'Near me')}</Button>;
}
