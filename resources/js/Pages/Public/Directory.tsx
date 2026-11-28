import { ComingSoonCity, LocateButton } from '@/Components/NearYou';
import { getPosition, geoMessage } from '@/lib/geo';
import { Link, router } from '@inertiajs/react';
import { toast } from '@/lib/swal';
import { Fragment, useEffect, useState } from 'react';
import CreatorCard from '@/Components/CreatorCard';
import { CityPicker } from '@/Components/forms';
import { Button, Check, Empty, Field, I, Input, Modal, Select, Title } from '@/Components/ui';
import { api } from '@/lib/http';
import { cx } from '@/lib/format';
import { useT } from '@/lib/i18n';

export function useDirectory(initial: any[], next: any, filters: any, base = '/creators') {
  const [items, setItems] = useState(initial);
  const [page, setPage] = useState(next);
  const [loading, setLoading] = useState(false);
  useEffect(() => { setItems(initial); setPage(next); }, [initial]);
  const more = async () => {
    if (!page) return; setLoading(true);
    try { const r = await api(`/creators.json?${new URLSearchParams({ ...filters, page: String(page) })}`); setItems((x) => [...x, ...r.items]); setPage(r.next); } finally { setLoading(false); }
  };
  const apply = (patch: any) => {
    const f = { ...filters, ...patch };
    Object.keys(f).forEach((k) => (f[k] === '' || f[k] === null || f[k] === undefined || f[k] === false) && delete f[k]);
    router.get(base, f, { preserveState: true, preserveScroll: false, replace: true });
  };
  return { items, page, loading, more, apply };
}

export function FiltersSheet({ open, onClose, filters, options, apply, t }: any) {
  const [f, setF] = useState<any>(filters);
  useEffect(() => setF(filters), [filters, open]);
  const set = (k: string, v: any) => setF((x: any) => ({ ...x, [k]: v }));
  return <Modal open={open} onClose={onClose} title={t('dir.filters', 'Filters')} size="lg"
    footer={<><Button variant="ghost" onClick={() => { apply({ followers: '', price_min: '', price_max: '', language: '', gender: '', rating: '', verified: '', available: '', platform: '' }); onClose(); }}>{t('dir.clear', 'Clear all')}</Button>
      <Button onClick={() => { apply(f); onClose(); }}>{t('dir.show', 'Show creators')}</Button></>}>
    <div className="grid gap-5 sm:grid-cols-2">
      <Field label={t('dir.followers', 'Followers')}><Select value={f.followers ?? ''} onChange={(e: any) => set('followers', e.target.value)} placeholder={t('dir.any', 'Any')} options={options.followers} /></Field>
      <Field label={t('dir.platform', 'Platform')}><Select value={f.platform ?? ''} onChange={(e: any) => set('platform', e.target.value)} placeholder={t('dir.any', 'Any')} options={options.platforms} /></Field>
      <Field label={t('dir.budget', 'Budget (₹)')}><div className="flex gap-2"><Input inputMode="numeric" placeholder="Min" value={f.price_min ?? ''} onChange={(e: any) => set('price_min', e.target.value.replace(/\D/g, ''))} /><Input inputMode="numeric" placeholder="Max" value={f.price_max ?? ''} onChange={(e: any) => set('price_max', e.target.value.replace(/\D/g, ''))} /></div></Field>
      <Field label={t('dir.language', 'Language')}><Select value={f.language ?? ''} onChange={(e: any) => set('language', e.target.value)} placeholder={t('dir.any', 'Any')} options={options.languages} /></Field>
      <Field label={t('dir.gender', 'Creator gender')}><Select value={f.gender ?? ''} onChange={(e: any) => set('gender', e.target.value)} placeholder={t('dir.any', 'Any')} options={{ female: t('g.female', 'Female'), male: t('g.male', 'Male'), other: t('g.other', 'Other') }} /></Field>
      <Field label={t('dir.rating', 'Rating')}><Select value={f.rating ?? ''} onChange={(e: any) => set('rating', e.target.value)} placeholder={t('dir.any', 'Any')} options={{ '4.5': t('dir.r45', '4.5+ rating'), '4': '4★ and up', '3': '3★ and up' }} /></Field>
      <div className="sm:col-span-2 flex flex-wrap gap-6">
        <Check checked={!!f.verified} onChange={(v: boolean) => set('verified', v ? 1 : '')} label={t('dir.verified', 'Verified only')} />
        <Check checked={!!f.available} onChange={(v: boolean) => set('available', v ? 1 : '')} label={t('dir.available', 'Available now')} />
      </div>
    </div>
  </Modal>;
}

export const sortLabel = (t: any, s: string) => ({ relevance: t('sort.relevance', 'Best match'), price_low: t('sort.price_low', 'Price: low to high'), price_high: t('sort.price_high', 'Price: high to low'), rating: t('sort.rating', 'Top rated'),
  followers: t('sort.followers', 'Most followers'), response: t('sort.response', 'Fastest reply'), newest: t('sort.newest', 'Newest'), near: t('sort.near', 'Near me') } as any)[s] ?? s;

export default function Directory({ items: initial, next, filters, options, landing, ad, shortlisted, cityStatus, nearArea: area }: any) {
  const t = useT();
  const { items, page, loading, more, apply } = useDirectory(initial, next, filters);
  const [sheet, setSheet] = useState(false);
  const [q, setQ] = useState(filters.q ?? '');
  const active = ['followers', 'price_min', 'price_max', 'language', 'gender', 'rating', 'verified', 'available', 'platform'].filter((k) => filters[k]).length;
  const near = async () => { try { const p = await getPosition(false); apply({ sort: 'near', lat: p.lat.toFixed(3), lng: p.lng.toFixed(3), city: '' }); } catch (e) { toast(geoMessage(t, e), 'info'); } };
  return <div className="container-k pt-5 sm:pt-8 pb-16">
    <Title />
    <header className="mb-4 sm:mb-6">
      {landing ? <>
        <nav className="text-sm text-muted mb-3 flex gap-2"><Link href="/creators" className="hover:text-ink">{t('nav.creators', 'Creators')}</Link>{landing.city && <><span>/</span><Link href={`/city/${landing.city.slug}`} className="hover:text-ink">{landing.city.name}</Link></>}{landing.category && <><span>/</span><span>{landing.category.name}</span></>}</nav>
        <h1 className="font-display text-[clamp(2rem,5vw,3.5rem)] font-extrabold leading-[1]" style={{ letterSpacing: '-.04em' }}>{landing.title}</h1>
        <p className="lede mt-3">{landing.intro ?? t('dir.landing_count', ':n creators ready to book', { n: landing.count })}</p>
      </> : <h1 className="font-display text-[clamp(1.7rem,5vw,3.5rem)] font-extrabold leading-[1]" style={{ letterSpacing: '-.04em' }}>{t('dir.title', 'Find creators near you')}</h1>}
    </header>

    {/* Phone: only a slim search bar sticks; city, near-me, sort and categories scroll away with the page. */}
    <div className="sticky top-14 sm:top-16 z-30 -mx-4 px-4 py-2.5 bg-bg/92 backdrop-blur-xl border-b border-line">
      <div className="flex gap-2 items-center">
        <form className="relative flex-1 min-w-0" onSubmit={(e) => { e.preventDefault(); apply({ q }); }}>
          <I n="magnifying-glass" className="absolute left-3.5 top-1/2 -translate-y-1/2 text-muted text-sm" />
          <Input value={q} onChange={(e: any) => setQ(e.target.value)} placeholder={t('dir.search', 'Name, niche or keyword')} className="pl-9 h-11" enterKeyHint="search" />
        </form>
        <CityPicker label={filters.city === 'all' ? t('dir.all_cities_l', 'All cities') : filters.city ? decodeURIComponent(filters.city).replace(/-/g, ' ') : (area?.auto ? area.name : '')} slug onChange={(v) => apply({ city: v ?? '' })} allowSuggest={false} className="hidden lg:block lg:w-60" />
        <button type="button" onClick={() => setSheet(true)} className="relative size-11 shrink-0 grid place-items-center rounded-sm border border-line bg-surface lg:w-auto lg:px-4 lg:gap-2 lg:flex lg:items-center" aria-label={t('dir.filters', 'Filters')}>
          <I n="sliders" /><span className="hidden lg:inline text-sm font-semibold">{t('dir.filters', 'Filters')}</span>
          {active > 0 && <span className="absolute -top-1.5 -right-1.5 lg:static min-w-5 h-5 px-1 grid place-items-center rounded-full bg-brand text-onbrand text-[11px] font-bold">{active}</span>}
        </button>
        <div className="hidden lg:flex gap-2"><LocateButton onLocated={(lat, lng) => apply({ sort: 'near', lat: String(lat), lng: String(lng), city: '' })} />
          <Select value={filters.sort ?? 'relevance'} onChange={(e: any) => e.target.value === 'near' ? near() : apply({ sort: e.target.value, lat: '', lng: '' })} options={options.sorts.map((s: string) => ({ value: s, label: sortLabel(t, s) }))} className="w-auto rounded-full" aria-label="Sort" /></div>
      </div>
    </div>
    <div className="lg:hidden mt-3 grid grid-cols-[1fr_auto] gap-2">
      <CityPicker label={filters.city === 'all' ? t('dir.all_cities_l', 'All cities') : filters.city ? decodeURIComponent(filters.city).replace(/-/g, ' ') : (area?.auto ? area.name : '')} slug onChange={(v) => apply({ city: v ?? '' })} allowSuggest={false} />
      <button type="button" onClick={near} className="h-11 px-3.5 rounded-sm border border-line bg-surface text-sm font-semibold inline-flex items-center gap-2"><I n="location-crosshairs" className="text-brandink" />{t('geo.near_me', 'Near me')}</button>
    </div>
    <div className="mt-3 mb-5 flex items-center gap-2">
      <div className="scroll-x gap-2 flex-1 min-w-0 -mr-4 pr-4 lg:mr-0 lg:pr-0">
        <button onClick={() => apply({ category: '' })} className={cx('chip shrink-0', !filters.category && 'chip-on')}>{t('dir.all', 'All')}</button>
        {options.categories.map((c: any) => <button key={c.slug} onClick={() => apply({ category: c.slug })} className={cx('chip shrink-0', filters.category === c.slug && 'chip-on')}>{c.icon && <I n={c.icon} className="text-xs" />}{c.name}</button>)}
      </div>
      <label className="lg:hidden relative shrink-0 chip px-3" title={sortLabel(t, filters.sort ?? 'relevance')}><I n="arrow-down-wide-short" className="text-xs" /><span className="sr-only">{sortLabel(t, filters.sort ?? 'relevance')}</span>
        <select value={filters.sort ?? 'relevance'} onChange={(e: any) => e.target.value === 'near' ? near() : apply({ sort: e.target.value, lat: '', lng: '' })} className="absolute inset-0 opacity-0" aria-label="Sort">{options.sorts.map((s: string) => <option key={s} value={s}>{sortLabel(t, s)}</option>)}</select></label>
    </div>

    {area && <div className="mb-5 flex flex-wrap items-center gap-2 text-sm"><span className="chip chip-on"><I n="location-dot" />{area.auto ? t('dir.area', 'Showing creators in & around :city', { city: area.name }) : t('dir.area_near', 'Near your location')}</span>
      <Link href="/creators?city=all" className="font-semibold text-brandink" preserveScroll>{t('dir.all_cities', 'See all cities')}</Link></div>}
    {cityStatus && !cityStatus.live && <div className="mb-8"><ComingSoonCity city={cityStatus} nearby={cityStatus.nearby_live} /></div>}

    {items.length === 0 && cityStatus && !cityStatus.live ? null : items.length === 0 ? <Empty icon="magnifying-glass" title={t('dir.empty', 'No creators match yet')} text={t('dir.empty_text', 'Try a nearby city or fewer filters. New creators join every day.')}
      action={<Button variant="outline" onClick={() => router.get('/creators')}>{t('dir.reset', 'Reset search')}</Button>} />
      : <>
        <div className="grid grid-cols-1 min-[340px]:grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
          {items.map((c: any, i: number) => <Fragment key={c.id}>
            <CreatorCard c={c} saved={shortlisted?.includes(c.id)} />
            {ad && i === 7 && <a href={ad.url} target="_blank" rel="sponsored noopener" className="col-span-2 relative overflow-hidden rounded-lg border border-line"><img src={ad.image} alt={ad.title} className="size-full object-cover" /><span className="absolute left-3 top-3 badge bg-black/60 text-white">Sponsored</span></a>}
          </Fragment>)}
        </div>
        {page && <div className="mt-10 text-center"><Button variant="soft" size="lg" loading={loading} onClick={more}>{t('dir.more', 'Show more creators')}</Button></div>}
      </>}

    {landing && (landing.nearby?.length > 0 || landing.related?.length > 0) && <div className="mt-16 grid gap-8 md:grid-cols-2">
      {landing.nearby?.length > 0 && <div><h2 className="font-display text-xl font-bold mb-3">{t('dir.nearby', 'Nearby towns')}</h2><div className="flex flex-wrap gap-2">{landing.nearby.map((n: any) => <Link key={n.url} href={n.url} className="chip">{n.name}</Link>)}</div></div>}
      {landing.related?.length > 0 && <div><h2 className="font-display text-xl font-bold mb-3">{t('dir.related', 'More in this city')}</h2><div className="flex flex-wrap gap-2">{landing.related.map((n: any) => <Link key={n.url} href={n.url} className="chip">{n.name}</Link>)}</div></div>}
    </div>}

    <FiltersSheet open={sheet} onClose={() => setSheet(false)} filters={filters} options={options} apply={apply} t={t} />
  </div>;
}
