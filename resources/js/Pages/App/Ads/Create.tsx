import { useForm } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { Alert, Button, Card, Field, I, Input, PageHeader, Title } from '@/Components/ui';
import { ChipSelect, CityPicker, ImageInput } from '@/Components/forms';
import { cx, rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function AdsCreate({ slots, categories, area, guidelines }: any) {
  const t = useT();
  const base = area === 'creator' ? '/creator' : '/app';
  const today = new Date().toISOString().slice(0, 10);
  const f = useForm<any>({ ad_slot_id: slots[0]?.id ?? '', title: '', target_url: '', image: null, image_mobile: null, starts_on: today, ends_on: new Date(Date.now() + 6 * 864e5).toISOString().slice(0, 10), budget: '', cities: [], categories: [] });
  const [cityNames, setCityNames] = useState<any[]>([]);
  const slot = slots.find((s: any) => s.id == f.data.ad_slot_id);
  const days = Math.max(1, Math.round((new Date(f.data.ends_on).getTime() - new Date(f.data.starts_on).getTime()) / 864e5) + 1);
  const total = useMemo(() => !slot ? 0 : slot.model === 'fixed_day' ? slot.price * days : Math.max(slot.price, Math.round(Number(f.data.budget || 0) * 100)), [slot, days, f.data.budget]);
  return <>
    <Title>{t('ads.new', 'New ad')}</Title>
    <PageHeader title={t('ads.new', 'New ad')} back={`${base}/ads`} />
    <form onSubmit={(e) => { e.preventDefault(); f.post(`${base}/ads`, { forceFormData: true }); }} className="grid gap-6 lg:grid-cols-[1fr_340px]">
      <div className="space-y-6">
        <Card><h2 className="font-display text-lg font-bold mb-4">1. {t('ads.where', 'Where should it show?')}</h2>
          <div className="grid gap-3 sm:grid-cols-2">{slots.map((s: any) => <button type="button" key={s.id} onClick={() => f.setData('ad_slot_id', s.id)} className={cx('text-left rounded-md border p-4', f.data.ad_slot_id == s.id ? 'border-brand bg-brand/[.07]' : 'border-line hover:border-linestrong')}>
            <div className="font-semibold">{s.name}</div><div className="text-sm text-muted mt-0.5">{rupees(s.price)} / {s.model === 'fixed_day' ? 'day' : s.model === 'cpc' ? 'click' : '1000 views'}{s.size && ` · ${s.size}`}</div>
            <div className="text-xs mt-2">{s.running >= s.max ? <span className="text-warning">{t('ads.full', 'Fully booked today')}</span> : <span className="text-success">{s.max - s.running} {t('ads.spots', 'spots free')}</span>}</div></button>)}</div>
        </Card>
        <Card><h2 className="font-display text-lg font-bold mb-4">2. {t('ads.creative', 'Banner')}</h2>
          <div className="grid gap-4 sm:grid-cols-[2fr_1fr]">
            <Field label={t('ads.desktop', 'Desktop image')} error={f.errors.image} help={slot?.size}><ImageInput value={f.data.image} onChange={(v) => f.setData('image', v)} aspect="aspect-[3/1]" /></Field>
            <Field label={t('ads.mobile', 'Mobile image')} optional error={f.errors.image_mobile}><ImageInput value={f.data.image_mobile} onChange={(v) => f.setData('image_mobile', v)} aspect="aspect-square" /></Field>
          </div>
          <div className="grid gap-4 sm:grid-cols-2 mt-4">
            <Field label={t('ads.headline', 'Headline (for screen readers)')} error={f.errors.title}><Input value={f.data.title} onChange={(e: any) => f.setData('title', e.target.value)} maxLength={80} required /></Field>
            <Field label={t('ads.link', 'Link')} error={f.errors.target_url}><Input type="url" value={f.data.target_url} onChange={(e: any) => f.setData('target_url', e.target.value)} placeholder="https://" required /></Field>
          </div>
        </Card>
        <Card><h2 className="font-display text-lg font-bold mb-4">3. {t('ads.when_who', 'Dates & audience')}</h2>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label={t('ads.start', 'Start')} error={f.errors.starts_on}><Input type="date" min={today} value={f.data.starts_on} onChange={(e: any) => f.setData('starts_on', e.target.value)} /></Field>
            <Field label={t('ads.end', 'End')} error={f.errors.ends_on}><Input type="date" min={f.data.starts_on} value={f.data.ends_on} onChange={(e: any) => f.setData('ends_on', e.target.value)} /></Field>
            {slot && slot.model !== 'fixed_day' && <Field label={t('ads.budget', 'Budget (₹)')} help={t('ads.budget_help', 'Ad stops when the budget is used.')}><Input inputMode="numeric" prefix="₹" value={f.data.budget} onChange={(e: any) => f.setData('budget', e.target.value.replace(/\D/g, ''))} /></Field>}
          </div>
          <Field label={t('ads.cities', 'Only in these cities')} optional className="mt-4" help={t('ads.cities_help', 'Leave empty to show everywhere.')}>
            <CityPicker label="" onChange={(id, it) => { if (id && !f.data.cities.includes(id)) { f.setData('cities', [...f.data.cities, id]); setCityNames([...cityNames, it]); } }} allowSuggest={false} />
            <div className="flex flex-wrap gap-1.5 mt-2">{cityNames.map((c) => <span key={c.id} className="chip h-7 text-xs">{c.name}<button type="button" onClick={() => { f.setData('cities', f.data.cities.filter((x: any) => x !== c.id)); setCityNames(cityNames.filter((x) => x.id !== c.id)); }}><I n="xmark" /></button></span>)}</div>
          </Field>
          <Field label={t('ads.categories', 'Only for these categories')} optional className="mt-4"><ChipSelect multiple max={10} options={categories.map((c: any) => ({ value: c.id, label: c.name }))} value={f.data.categories} onChange={(v) => f.setData('categories', v)} /></Field>
        </Card>
      </div>
      <aside className="lg:sticky lg:top-24 self-start space-y-4">
        <Card><div className="text-sm text-muted">{t('ads.total', 'Total')}</div><div className="font-display text-4xl font-extrabold">{rupees(total)}</div>
          <div className="text-sm text-muted mt-1">{slot?.model === 'fixed_day' ? `${days} day(s) × ${rupees(slot?.price)}` : t('ads.prepaid', 'Prepaid budget')}</div>
          {(f.errors as any).verify && <Alert tone="warning" className="mt-3">{(f.errors as any).verify}</Alert>}{(f.errors as any).ad && <Alert tone="danger" className="mt-3">{(f.errors as any).ad}</Alert>}
          <Button type="submit" size="lg" className="w-full mt-5" loading={f.processing}>{t('ads.continue', 'Continue to payment')}</Button>
          <p className="text-xs text-muted mt-3"><I n="rotate-left" /> {t('ads.refund', 'Full refund if we reject your ad.')}</p></Card>
        {guidelines && <Card><div className="font-semibold mb-2">{t('ads.guidelines', 'Ad guidelines')}</div><div className="text-sm text-muted whitespace-pre-line">{guidelines}</div></Card>}
      </aside>
    </form>
  </>;
}
