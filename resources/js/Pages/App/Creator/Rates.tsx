import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Button, Card, Empty, Field, I, Input, Modal, PageHeader, Select, Textarea, Title, Toggle } from '@/Components/ui';
import { api } from '@/lib/http';
import { deliverableLabel, rupees } from '@/lib/format';
import { confirm } from '@/lib/swal';
import { useT } from '@/lib/i18n';

export default function Rates({ cards, extras, deliverables, commission, limit, minRate, barter, retainers }: any) {
  const t = useT();
  const [edit, setEdit] = useState<any>(null);
  const ex = useForm({ kind: 'rush', label: '', amount: '', percent: '' });
  return <>
    <Title>{t('nav.rates', 'Rates & packages')}</Title>
    <PageHeader title={t('nav.rates', 'Rates & packages')} sub={t('rates.sub', 'You set your rate. Brands see one all-inclusive price. Platform commission: :c%.', { c: commission })}
      actions={<Button icon="plus" onClick={() => setEdit({ deliverable: deliverables.find((d: string) => !cards.some((c: any) => c.deliverable === d)) ?? 'reel', rate: '', delivery_days: 3, revisions: 1, usage_rights_days: 30, description: '', is_active: true })} disabled={limit >= 0 && cards.length >= limit}>{t('rates.add', 'Add package')}</Button>} />
    {barter && <Card className="mb-5"><Toggle checked={barter.accepts} onChange={(v) => router.put('/creator/barter', { accepts: v }, { preserveScroll: true })} label={<span><I n="gift" className="text-accent" /> {t('barter.accept', 'I am open to barter collabs')}</span>}
      help={t('barter.accept_help', 'Brands can offer a product, meal or stay instead of money. You still choose which requests to accept.')} /></Card>}
    {cards.length === 0 ? <Empty icon="tags" title={t('rates.none', 'No packages yet')} text={t('rates.none_text', 'Add at least one so brands can book you.')} />
      : <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">{cards.map((c: any) => <Card key={c.id} className={c.is_active ? '' : 'opacity-60'}>
        <div className="flex justify-between gap-3"><h2 className="font-display text-lg font-bold">{c.title || deliverableLabel(c.deliverable)}</h2>{!c.is_active && <Badge>{t('rates.off', 'Hidden')}</Badge>}</div>
        <dl className="mt-4 grid grid-cols-3 gap-2 text-center">
          <div className="rounded-sm bg-surface2 p-2"><dt className="text-[11px] text-muted">{t('rates.your_rate_s', 'Your rate')}</dt><dd className="font-semibold tabular-nums">{rupees(c.rate * 100)}</dd></div>
          <div className="rounded-sm bg-brand/10 p-2"><dt className="text-[11px] text-muted">{t('rates.you_get', 'You get')}</dt><dd className="font-semibold tabular-nums text-brandink">{rupees(c.you_get)}</dd></div>
          <div className="rounded-sm bg-surface2 p-2"><dt className="text-[11px] text-muted">{t('rates.brand_sees', 'Brand sees')}</dt><dd className="font-semibold tabular-nums">{rupees(c.brand_sees)}</dd></div></dl>
        <p className="text-xs text-muted mt-3">{t('book.days', ':n-day delivery', { n: c.delivery_days })} · {t('book.revisions', ':n revision(s)', { n: c.revisions })} · {t('book.usage', ':n-day usage', { n: c.usage_rights_days })}</p>
        <div className="flex gap-2 mt-4"><Button size="sm" variant="soft" onClick={() => setEdit(c)}>{t('common.edit', 'Edit')}</Button><Button size="sm" variant="ghost" onClick={async () => (await confirm(t('rates.delete', 'Delete this package?'), '', { danger: true })) && router.delete(`/creator/rates/${c.id}`, { preserveScroll: true })}>{t('common.delete', 'Delete')}</Button></div>
      </Card>)}</div>}
    <section className="mt-10 max-w-3xl"><h2 className="font-display text-xl font-bold mb-1">{t('rates.extras', 'Add-ons')}</h2><p className="text-muted text-sm mb-4">{t('rates.extras_sub', 'Rush delivery, extra usage rights, travel — brands can add these to a booking.')}</p>
      {extras.length > 0 && <div className="card divide-y divide-line mb-4" style={{ padding: 0 }}>{extras.map((x: any) => <div key={x.id} className="flex items-center justify-between p-4 text-sm"><span><b>{x.label}</b> <span className="text-muted capitalize">· {x.kind.replace('_', ' ')}</span></span>
        <span className="flex items-center gap-3">{x.amount > 0 ? rupees(x.amount * 100) : `+${x.percent}%`}<button onClick={() => router.delete(`/creator/rates/extras/${x.id}`, { preserveScroll: true })} className="text-muted hover:text-danger" aria-label="Delete"><I n="trash" /></button></span></div>)}</div>}
      <Card><form onSubmit={(e) => { e.preventDefault(); ex.post('/creator/rates/extras', { preserveScroll: true, onSuccess: () => ex.reset() }); }} className="grid sm:grid-cols-[140px_1fr_110px_100px_auto] gap-3 items-end">
        <Field label={t('rates.kind', 'Type')}><Select value={ex.data.kind} onChange={(e: any) => ex.setData('kind', e.target.value)} options={{ rush: 'Rush', usage: 'Usage rights', travel: 'Travel', raw_files: 'Raw files', exclusivity: 'Exclusivity', other: 'Other' }} /></Field>
        <Field label={t('rates.label', 'Label')}><Input value={ex.data.label} onChange={(e: any) => ex.setData('label', e.target.value)} placeholder="24h delivery" /></Field>
        <Field label="₹"><Input inputMode="numeric" value={ex.data.amount} onChange={(e: any) => ex.setData('amount', e.target.value.replace(/\D/g, ''))} /></Field>
        <Field label={t('rates.or_pct', 'or %')}><Input inputMode="numeric" value={ex.data.percent} onChange={(e: any) => ex.setData('percent', e.target.value.replace(/\D/g, ''))} /></Field>
        <Button type="submit" loading={ex.processing} disabled={!ex.data.label}>{t('common.add', 'Add')}</Button></form></Card>
    </section>
    {edit && <RateModal card={edit} deliverables={deliverables} minRate={minRate} commission={commission} retainers={retainers} onClose={() => setEdit(null)} />}
  </>;
}

function RateModal({ card, deliverables, minRate, commission, onClose, retainers }: any) {
  const t = useT();
  const f = useForm<any>({ billing: card.billing ?? 'once', posts_per_month: card.posts_per_month || 4, id: card.id ?? null, deliverable: card.deliverable, title: card.title ?? '', rate: card.rate ?? '', delivery_days: card.delivery_days, revisions: card.revisions, usage_rights_days: card.usage_rights_days, description: card.description ?? '', is_active: card.is_active ?? true });
  const [sug, setSug] = useState<any>(null);
  const suggest = async () => setSug(await api(`/creator/rates/suggest/${f.data.deliverable}`));
  return <Modal open onClose={onClose} title={card.id ? t('rates.edit', 'Edit package') : t('rates.add', 'Add package')} size="lg"
    footer={<><Button variant="ghost" onClick={onClose}>{t('common.cancel', 'Cancel')}</Button><Button loading={f.processing} onClick={() => f.post('/creator/rates', { preserveScroll: true, onSuccess: onClose })}>{t('common.save', 'Save')}</Button></>}>
    <div className="grid gap-4 sm:grid-cols-2">
      <Field label={t('rates.deliverable', 'Deliverable')}><Select value={f.data.deliverable} disabled={!!card.id} onChange={(e: any) => { f.setData('deliverable', e.target.value); setSug(null); }} options={deliverables.map((d: string) => ({ value: d, label: deliverableLabel(d) }))} /></Field>
      <Field label={t('rates.title', 'Package name')} optional><Input value={f.data.title} onChange={(e: any) => f.setData('title', e.target.value)} placeholder={deliverableLabel(f.data.deliverable)} /></Field>
      <Field label={t('rates.your_rate_s', 'Your rate')} error={f.errors.rate} help={<>{t('rates.min', 'Minimum ₹:m', { m: minRate })} · {t('rates.after', 'You get ≈ :n', { n: rupees(Math.round(Number(f.data.rate || 0) * (1 - commission / 100) * 100)) })} · <button type="button" className="text-brandink" onClick={suggest}>{t('rates.suggest', 'What should I charge?')}</button></>}>
        <Input inputMode="numeric" prefix="₹" value={f.data.rate} onChange={(e: any) => f.setData('rate', e.target.value.replace(/\D/g, ''))} /></Field>
      <Field label={t('rates.days', 'Delivery (days)')}><Input type="number" min={1} max={90} value={f.data.delivery_days} onChange={(e: any) => f.setData('delivery_days', Number(e.target.value))} /></Field>
      <Field label={t('rates.revisions', 'Revisions included')}><Input type="number" min={0} max={5} value={f.data.revisions} onChange={(e: any) => f.setData('revisions', Number(e.target.value))} /></Field>
      <Field label={t('rates.usage', 'Usage rights (days)')}><Input type="number" min={0} value={f.data.usage_rights_days} onChange={(e: any) => f.setData('usage_rights_days', Number(e.target.value))} /></Field>
      <Field label={t('rates.desc', 'What’s included')} optional className="sm:col-span-2"><Textarea rows={3} value={f.data.description} onChange={(e: any) => f.setData('description', e.target.value)} /></Field>
      {retainers && <div className="sm:col-span-2 rounded-md border border-line p-3"><Toggle checked={(f.data as any).billing === 'monthly'} onChange={(v) => f.setData('billing' as any, v ? 'monthly' : 'once')} label={t('rates.monthly', 'Monthly package (brand pays this every month)')} />
        {(f.data as any).billing === 'monthly' && <Field label={t('rates.posts', 'Posts per month')} className="mt-3 max-w-40"><Input type="number" min={1} max={60} value={(f.data as any).posts_per_month || 4} onChange={(e: any) => f.setData('posts_per_month' as any, Number(e.target.value))} /></Field>}</div>}
      <div className="sm:col-span-2"><Toggle checked={f.data.is_active} onChange={(v) => f.setData('is_active', v)} label={t('rates.visible', 'Show on my profile')} /></div>
      {sug && <Alert tone="accent" className="sm:col-span-2" title={t('rates.market', 'Market rate near you')}>{rupees(sug.low)} – {rupees(sug.high)} · {t('rates.typical', 'typical :m', { m: rupees(sug.mid) })}
        <div className="text-xs text-muted mt-1">{sug.note}</div>
        <Button size="sm" variant="soft" className="mt-2" onClick={() => f.setData('rate', String(Math.round(sug.mid / 100)))}>{t('rates.use_mid', 'Use :m', { m: rupees(sug.mid) })}</Button>
        <div className="text-xs mt-1">{t('rates.tip_value', 'Tip: at or below the typical price you get a “Great value” badge — brands pick those first.')}</div></Alert>}
    </div>
  </Modal>;
}
