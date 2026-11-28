import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Button, Card, Field, I, Input, PageHeader, Segmented, Select, Textarea, Title } from '@/Components/ui';
import { CityPicker, TagInput } from '@/Components/forms';
import { deliverableLabel } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function CampaignForm({ campaign: c, categories, deliverableTypes, openEnabled }: any) {
  const t = useT();
  const [city, setCity] = useState(c?.city ?? '');
  const f = useForm<any>({ title: c?.title ?? '', type: c?.type ?? 'brief', description: c?.description ?? '', budget_min: c?.budget_min ?? '', budget_max: c?.budget_max ?? '', deliverables: c?.deliverables ?? [{ type: 'reel', qty: 1 }],
    start_date: c?.start_date ?? '', end_date: c?.end_date ?? '', dos: c?.dos ?? '', donts: c?.donts ?? '', hashtags: c?.hashtags ?? '', references: c?.references ?? [], city_id: c?.city_id ?? '', category_id: c?.category_id ?? '' });
  const setDel = (i: number, k: string, v: any) => f.setData('deliverables', f.data.deliverables.map((d: any, j: number) => j === i ? { ...d, [k]: v } : d));
  const submit = (e: any) => { e.preventDefault(); c ? f.put(`/app/campaigns/${c.id}`) : f.post('/app/campaigns'); };
  return <>
    <Title>{c ? c.title : t('camp.new', 'New campaign')}</Title>
    <PageHeader back={c ? `/app/campaigns/${c.id}` : '/app/campaigns'} title={c ? t('camp.edit', 'Edit campaign') : t('camp.new', 'New campaign')} />
    <form onSubmit={submit} className="grid gap-6 lg:grid-cols-[1fr_320px] max-w-5xl">
      <div className="space-y-6">
        <Card className="space-y-4">
          <Field label={t('camp.title_l', 'Campaign name')} error={f.errors.title}><Input value={f.data.title} onChange={(e: any) => f.setData('title', e.target.value)} placeholder={t('camp.title_ph', 'Diwali sweets launch')} required /></Field>
          {openEnabled && <Field label={t('camp.how', 'How do creators join?')}><Segmented value={f.data.type} onChange={(v) => f.setData('type', v)} options={[{ value: 'brief', label: t('camp.invite', 'I invite them') }, { value: 'open', label: t('camp.open_apply', 'They apply') }]} /></Field>}
          <Field label={t('camp.brief', 'Brief')} error={f.errors.description} help={t('camp.brief_help', 'What you sell, who it is for, and what the content should make people do.')}><Textarea rows={6} value={f.data.description} onChange={(e: any) => f.setData('description', e.target.value)} required /></Field>
        </Card>
        <Card><h2 className="font-display text-lg font-bold mb-4">{t('camp.deliverables', 'Deliverables')}</h2>
          <div className="space-y-2">{f.data.deliverables.map((d: any, i: number) => <div key={i} className="flex gap-2">
            <Select value={d.type} onChange={(e: any) => setDel(i, 'type', e.target.value)} options={deliverableTypes.map((x: string) => ({ value: x, label: deliverableLabel(x) }))} className="flex-1" />
            <Input type="number" min={1} value={d.qty} onChange={(e: any) => setDel(i, 'qty', Number(e.target.value))} className="w-24" />
            <button type="button" className="btn-icon" onClick={() => f.setData('deliverables', f.data.deliverables.filter((_: any, j: number) => j !== i))} aria-label="Remove"><I n="xmark" /></button></div>)}</div>
          <Button variant="soft" size="sm" icon="plus" className="mt-3" onClick={() => f.setData('deliverables', [...f.data.deliverables, { type: 'story', qty: 1 }])}>{t('camp.add', 'Add')}</Button>
        </Card>
        <Card className="grid gap-4 sm:grid-cols-2">
          <Field label={t('camp.dos', 'Do’s')} optional><Textarea rows={3} value={f.data.dos} onChange={(e: any) => f.setData('dos', e.target.value)} /></Field>
          <Field label={t('camp.donts', 'Don’ts')} optional><Textarea rows={3} value={f.data.donts} onChange={(e: any) => f.setData('donts', e.target.value)} /></Field>
          <Field label={t('camp.hashtags', 'Hashtags / tags')} optional className="sm:col-span-2"><Input value={f.data.hashtags} onChange={(e: any) => f.setData('hashtags', e.target.value)} placeholder="#diwali #varanasi @yourbrand" /></Field>
          <Field label={t('camp.refs', 'Reference links')} optional className="sm:col-span-2"><TagInput value={f.data.references} onChange={(v) => f.setData('references', v)} placeholder="https://instagram.com/reel/…" /></Field>
        </Card>
      </div>
      <aside className="space-y-4 lg:sticky lg:top-24 self-start">
        <Card className="space-y-4">
          <Field label={t('camp.budget', 'Budget per creator (₹)')}><div className="flex gap-2"><Input inputMode="numeric" placeholder="Min" value={f.data.budget_min} onChange={(e: any) => f.setData('budget_min', e.target.value.replace(/\D/g, ''))} /><Input inputMode="numeric" placeholder="Max" value={f.data.budget_max} onChange={(e: any) => f.setData('budget_max', e.target.value.replace(/\D/g, ''))} /></div></Field>
          <Field label={t('camp.dates', 'Dates')}><div className="grid grid-cols-2 gap-2"><Input type="date" value={f.data.start_date} onChange={(e: any) => f.setData('start_date', e.target.value)} /><Input type="date" value={f.data.end_date} onChange={(e: any) => f.setData('end_date', e.target.value)} /></div></Field>
          <Field label={t('form.city', 'City')} optional><CityPicker label={city} onChange={(id, it) => { f.setData('city_id', id ?? ''); setCity(it?.name ?? ''); }} /></Field>
          <Field label={t('camp.category', 'Category')} optional><Select value={f.data.category_id} onChange={(e: any) => f.setData('category_id', e.target.value)} placeholder={t('dir.any', 'Any')} options={categories.map((x: any) => ({ value: x.id, label: x.name }))} /></Field>
          <Button type="submit" size="lg" className="w-full" loading={f.processing}>{c ? t('common.save', 'Save changes') : t('camp.save', 'Save campaign')}</Button>
        </Card>
      </aside>
    </form>
  </>;
}
