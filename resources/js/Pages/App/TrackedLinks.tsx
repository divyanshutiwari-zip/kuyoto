import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Button, Card, Copy, Empty, Field, I, Input, Modal, PageHeader, Select, Title } from '@/Components/ui';
import { compact, rupees } from '@/lib/format';
import { confirm } from '@/lib/swal';
import { useT } from '@/lib/i18n';

export default function TrackedLinks({ area, links, creators, default_percent }: any) {
  const t = useT();
  const [open, setOpen] = useState(false);
  const [how, setHow] = useState<any>(null);
  const brand = area === 'brand';
  return <>
    <Title>{t('nav.tracked', 'Sales links')}</Title>
    <PageHeader title={t('nav.tracked', 'Sales links')} sub={brand ? t('trk.sub_brand', 'Give a creator a special link. See clicks and orders, and pay them a commission on every sale.') : t('trk.sub_creator', 'Links brands gave you. Share them — you earn a commission on every sale.')}
      actions={brand && <Button icon="plus" onClick={() => setOpen(true)} disabled={!creators.length}>{t('trk.new', 'New link')}</Button>} />
    {links.length === 0 ? <Empty icon="arrow-pointer" title={t('trk.none', 'No sales links yet')} text={brand ? t('trk.none_brand', 'Book a creator first, then create a link for them here.') : t('trk.none_creator', 'When a brand creates a link for you, it shows up here.')} />
      : <div className="grid gap-3 lg:grid-cols-2">{links.map((l: any) => <Card key={l.id} className={l.active ? '' : 'opacity-60'}>
        <div className="flex items-start justify-between gap-3"><div className="min-w-0"><div className="font-semibold truncate">{brand ? l.creator.name : l.brand}</div><div className="text-xs text-muted truncate">{l.target}</div></div><Badge tone="accent">{l.percent}% {t('trk.per_sale', 'per sale')}</Badge></div>
        <div className="mt-3 flex gap-2"><div className="input flex items-center font-mono text-xs min-w-0 h-10"><span className="truncate">{l.url}</span></div><Copy text={l.url} className="h-10" /></div>
        <dl className="mt-4 grid grid-cols-4 gap-2 text-center text-sm">{[[t('trk.clicks', 'Clicks'), compact(l.clicks)], [t('trk.orders', 'Orders'), l.orders], [t('trk.sales', 'Sales'), rupees(l.sales)], [brand ? t('trk.due', 'Due') : t('trk.earned', 'Earned'), rupees(brand ? l.due : (l.paid ?? 0) + l.due)]].map(([k, v]: any) => <div key={k} className="rounded-sm bg-surface2 p-2"><dt className="text-[11px] text-muted">{k}</dt><dd className="font-semibold tabular-nums truncate">{v}</dd></div>)}</dl>
        {!brand && l.due > 0 && <p className="text-xs text-muted mt-2">{t('trk.pending', ':a waiting for the brand to pay', { a: rupees(l.due) })}</p>}
        {brand && <div className="mt-4 flex flex-wrap gap-2">{l.due > 0 && <Button size="sm" icon="indian-rupee-sign" onClick={async () => { if (await confirm(t('trk.pay_q', 'Pay :a commission from your wallet?', { a: rupees(l.due) }))) router.post(`/app/tracked-links/${l.id}/pay`, {}, { preserveScroll: true }); }}>{t('trk.pay', 'Pay :a', { a: rupees(l.due) })}</Button>}
          <Button size="sm" variant="soft" icon="code" onClick={() => setHow(l)}>{t('trk.setup', 'Record sales')}</Button>
          <Button size="sm" variant="ghost" onClick={() => router.post(`/app/tracked-links/${l.id}/toggle`, {}, { preserveScroll: true })}>{l.active ? t('trk.pause', 'Pause') : t('trk.resume', 'Resume')}</Button></div>}
      </Card>)}</div>}
    {open && <New onClose={() => setOpen(false)} creators={creators} percent={default_percent} />}
    {how && <Modal open onClose={() => setHow(null)} title={t('trk.setup', 'Record sales')} size="lg">
      <p className="text-sm text-muted">{t('trk.how1', 'Visitors land on your site with ?ref=CODE in the address. When such a visitor orders, your website (or you, by hand) opens this address once per order:')}</p>
      <div className="mt-3 flex gap-2"><div className="input flex items-center font-mono text-xs min-w-0 h-auto py-2 break-all">{how.postback}</div><Copy text={how.postback} /></div>
      <p className="text-sm text-muted mt-3">{t('trk.how2', 'Replace AMOUNT with the order value in rupees and ORDER_ID with your order number. The same order is never counted twice. Keep this address private — it contains your secret key.')}</p>
    </Modal>}
  </>;
}

function New({ onClose, creators, percent }: any) {
  const t = useT();
  const f = useForm<any>({ creator: creators[0]?.value ?? '', target_url: 'https://', commission_percent: percent });
  return <Modal open onClose={onClose} title={t('trk.new', 'New link')} footer={<><Button variant="ghost" onClick={onClose}>{t('common.cancel', 'Cancel')}</Button><Button loading={f.processing} onClick={() => f.post('/app/tracked-links', { preserveScroll: true, onSuccess: onClose })}>{t('common.create', 'Create')}</Button></>}>
    <div className="space-y-4">
      <Field label={t('trk.creator', 'Creator (someone you have booked)')}><Select value={f.data.creator} onChange={(e: any) => f.setData('creator', e.target.value)} options={creators} /></Field>
      <Field label={t('trk.target', 'Your shop / product page')} error={f.errors.target_url}><Input type="url" inputMode="url" value={f.data.target_url} onChange={(e: any) => f.setData('target_url', e.target.value)} /></Field>
      <Field label={t('trk.percent', 'Commission per sale (%)')} error={f.errors.commission_percent}><Input inputMode="decimal" suffix="%" value={f.data.commission_percent} onChange={(e: any) => f.setData('commission_percent', e.target.value.replace(/[^\d.]/g, ''))} /></Field>
      <p className="text-xs text-muted"><I n="circle-info" /> {t('trk.note', 'Commission is paid by you from your wallet, on top of the booking price.')}</p>
    </div>
  </Modal>;
}
