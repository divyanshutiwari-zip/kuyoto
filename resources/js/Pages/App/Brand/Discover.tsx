import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import CreatorCard from '@/Components/CreatorCard';
import { CityPicker } from '@/Components/forms';
import { Alert, Button, Card, Empty, Field, I, Input, Modal, PageHeader, Select, Textarea, Title, Toggle } from '@/Components/ui';
import { FiltersSheet, sortLabel } from '@/Pages/Public/Directory';
import { api } from '@/lib/http';
import { cx } from '@/lib/format';
import { confirm, toast } from '@/lib/swal';
import { useT } from '@/lib/i18n';

export default function Discover({ items: initial, next, filters, options, saved, shortlists, shortlisted, ai, compareMax, areaCity }: any) {
  const t = useT();
  const [items, setItems] = useState(initial);
  const [page, setPage] = useState(next);
  const [loading, setLoading] = useState(false);
  const [sheet, setSheet] = useState(false);
  const [q, setQ] = useState(filters.q ?? '');
  const [cmp, setCmp] = useState<string[]>([]);
  const [aiOpen, setAiOpen] = useState(false);
  useEffect(() => { setItems(initial); setPage(next); }, [initial]);
  const apply = (patch: any) => { const f = { ...filters, ...patch }; Object.keys(f).forEach((k) => (!f[k] && f[k] !== 0) && delete f[k]); router.get('/app/discover', f, { preserveState: true, replace: true }); };
  const more = async () => { setLoading(true); try { const r = await api(`/creators.json?${new URLSearchParams({ ...filters, page: String(page) })}`); setItems((x: any) => [...x, ...r.items]); setPage(r.next); } finally { setLoading(false); } };
  const toggleCmp = (id: string) => setCmp((c) => c.includes(id) ? c.filter((x) => x !== id) : c.length >= compareMax ? (toast(t('disc.cmp_max', 'Compare up to :n', { n: compareMax }), 'info'), c) : [...c, id]);
  const save = async () => { const name = await confirm(t('disc.save_title', 'Save this search'), t('disc.save_text', 'We can alert you when new creators match.'), { input: 'text', placeholder: t('disc.save_ph', 'e.g. Food creators Varanasi'), confirm: t('common.save', 'Save') });
    if (name) router.post('/app/saved-searches', { name, query: filters, alert: true }, { preserveScroll: true }); };
  const active = ['followers', 'price_min', 'price_max', 'language', 'gender', 'rating', 'verified', 'available', 'platform'].filter((k) => filters[k]).length;
  return <>
    <Title>{t('nav.discover', 'Discover')}</Title>
    <PageHeader title={t('nav.find', 'Find creators')} actions={<>{ai && <Button variant="outline" size="sm" icon="wand-magic-sparkles" onClick={() => setAiOpen(true)}>{t('disc.ai', 'AI match')}</Button>}<Button variant="soft" size="sm" icon="bookmark" onClick={save}><span className="hidden sm:inline">{t('disc.save', 'Save search')}</span><span className="sm:hidden">{t('common.save', 'Save')}</span></Button></>} />
    {saved.length > 0 && <div className="scroll-x gap-2 mb-4">{saved.map((s: any) => <span key={s.id} className="chip shrink-0 pr-1.5"><button onClick={() => router.get('/app/discover', s.query)}><I n="bookmark" className="text-xs text-muted mr-1" />{s.name}</button>
      <button onClick={() => router.delete(`/app/saved-searches/${s.id}`, { preserveScroll: true })} className="size-6 grid place-items-center rounded-full hover:bg-surface2" aria-label="Remove"><I n="xmark" className="text-xs" /></button></span>)}</div>}
    <div className="flex gap-2 mb-2.5">
      <form className="relative flex-1 min-w-0" onSubmit={(e) => { e.preventDefault(); apply({ q }); }}><I n="magnifying-glass" className="absolute left-3.5 top-1/2 -translate-y-1/2 text-muted text-sm" /><Input value={q} onChange={(e: any) => setQ(e.target.value)} placeholder={t('dir.search', 'Name, niche or keyword')} className="pl-9" enterKeyHint="search" /></form>
      <CityPicker label={filters.city === 'all' ? t('dir.all_cities_l', 'All cities') : filters.city ? String(filters.city).replace(/-/g, ' ') : (areaCity ?? '')} slug onChange={(v) => apply({ city: v ?? '' })} allowSuggest={false} className="hidden lg:block lg:w-60" />
      <button type="button" onClick={() => setSheet(true)} className="relative size-11 shrink-0 grid place-items-center rounded-sm border border-line bg-surface lg:w-auto lg:px-4 lg:flex lg:items-center lg:gap-2" aria-label={t('dir.filters', 'Filters')}>
        <I n="sliders" /><span className="hidden lg:inline text-sm font-semibold">{t('dir.filters', 'Filters')}</span>{active > 0 && <span className="absolute -top-1.5 -right-1.5 lg:static min-w-5 h-5 px-1 grid place-items-center rounded-full bg-brand text-onbrand text-[11px] font-bold">{active}</span>}</button>
      <Select value={filters.sort ?? 'relevance'} onChange={(e: any) => apply({ sort: e.target.value })} options={options.sorts.filter((x: string) => x !== 'near').map((x: string) => ({ value: x, label: sortLabel(t, x) }))} className="hidden lg:block lg:w-48" />
    </div>
    <div className="lg:hidden mb-2.5 grid grid-cols-[1fr_auto] gap-2">
      <CityPicker label={filters.city === 'all' ? t('dir.all_cities_l', 'All cities') : filters.city ? String(filters.city).replace(/-/g, ' ') : (areaCity ?? '')} slug onChange={(v) => apply({ city: v ?? '' })} allowSuggest={false} />
      <label className="relative h-11 px-3.5 rounded-sm border border-line bg-surface inline-flex items-center gap-2 text-sm font-semibold"><I n="arrow-down-wide-short" /><span className="sr-only">{sortLabel(t, filters.sort ?? 'relevance')}</span>
        <select value={filters.sort ?? 'relevance'} onChange={(e: any) => apply({ sort: e.target.value })} className="absolute inset-0 opacity-0" aria-label="Sort">{options.sorts.filter((x: string) => x !== 'near').map((x: string) => <option key={x} value={x}>{sortLabel(t, x)}</option>)}</select></label>
    </div>
    {areaCity && !filters.city && <div className="mb-3 flex flex-wrap items-center gap-2 text-sm"><span className="chip chip-on"><I n="location-dot" />{t('dir.area', 'Showing creators in & around :city', { city: areaCity })}</span>
      <button onClick={() => apply({ city: 'all' })} className="font-semibold text-brandink">{t('dir.all_cities', 'See all cities')}</button></div>}
    <div className="scroll-x gap-2 mb-6"><button onClick={() => apply({ category: '' })} className={cx('chip shrink-0', !filters.category && 'chip-on')}>{t('dir.all', 'All')}</button>
      {options.categories.map((c: any) => <button key={c.slug} onClick={() => apply({ category: c.slug })} className={cx('chip shrink-0', filters.category === c.slug && 'chip-on')}>{c.name}</button>)}</div>
    {items.length === 0 ? <Empty icon="magnifying-glass" title={t('dir.empty', 'No creators match yet')} text={t('dir.empty_text', 'Try a nearby city or fewer filters.')} />
      : <div className="grid grid-cols-1 min-[340px]:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4">{items.map((c: any) => <CreatorCard key={c.id} c={c} saved={shortlisted.includes(c.id)} compare={cmp.includes(c.id)} onCompare={toggleCmp} />)}</div>}
    {page && <div className="text-center mt-8"><Button variant="soft" loading={loading} onClick={more}>{t('dir.more', 'Show more')}</Button></div>}
    {cmp.length > 0 && <div className="fixed bottom-20 lg:bottom-6 left-1/2 -translate-x-1/2 z-sheet flex items-center gap-3 rounded-full border border-line bg-elevated pl-5 pr-2 py-2 shadow-lg">
      <span className="text-sm font-medium">{t('disc.cmp_n', ':n selected', { n: cmp.length })}</span><Button size="sm" variant="ghost" onClick={() => setCmp([])}>{t('common.clear', 'Clear')}</Button>
      <Button size="sm" href={`/app/compare?ids=${cmp.join(',')}`} disabled={cmp.length < 2}>{t('disc.compare', 'Compare')}</Button></div>}
    <FiltersSheet open={sheet} onClose={() => setSheet(false)} filters={filters} options={options} apply={apply} t={t} />
    {aiOpen && <AiMatch onClose={() => setAiOpen(false)} city={filters.city} />}
  </>;
}

function AiMatch({ onClose, city }: any) {
  const t = useT();
  const [brief, setBrief] = useState('');
  const [budget, setBudget] = useState('');
  const [res, setRes] = useState<any[] | null>(null);
  const [busy, setBusy] = useState(false);
  const run = async () => { setBusy(true); try { setRes((await api('/app/ai/match', { body: { brief, city, budget: budget ? Number(budget) : null } })).items); } catch (e: any) { toast(e.message, 'error'); } finally { setBusy(false); } };
  return <Modal open onClose={onClose} title={t('disc.ai', 'AI match')} size="xl">
    <div className="grid gap-3 sm:grid-cols-[1fr_160px_auto] items-end">
      <Field label={t('disc.ai_brief', 'Describe your campaign')}><Textarea rows={2} value={brief} onChange={(e: any) => setBrief(e.target.value)} placeholder={t('disc.ai_ph', 'New momo stall near BHU, want students to visit this weekend')} /></Field>
      <Field label={t('disc.budget', 'Budget ₹')}><Input inputMode="numeric" value={budget} onChange={(e: any) => setBudget(e.target.value.replace(/\D/g, ''))} /></Field>
      <Button onClick={run} loading={busy} disabled={brief.length < 10} icon="wand-magic-sparkles">{t('disc.ai_go', 'Match')}</Button>
    </div>
    {res && (res.length ? <div className="grid grid-cols-1 min-[340px]:grid-cols-2 md:grid-cols-4 gap-3 mt-6">{res.map((c: any) => <CreatorCard key={c.id} c={c} />)}</div> : <Alert className="mt-6">{t('disc.ai_none', 'No matches — try a broader brief.')}</Alert>)}
  </Modal>;
}
