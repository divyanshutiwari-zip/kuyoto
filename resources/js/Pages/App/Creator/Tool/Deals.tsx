import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { StateBadge } from '@/Components/booking';
import { Button, Card, Field, I, Input, Modal, PageHeader, Select, Textarea, Title } from '@/Components/ui';
import { rupees } from '@/lib/format';
import { confirm } from '@/lib/swal';
import { useT } from '@/lib/i18n';
import { ToolNav } from './Index';

const STAGES = ['lead', 'pitched', 'negotiating', 'won', 'delivered', 'paid', 'lost'];

export default function Deals({ items, kuyoto }: any) {
  const t = useT();
  const [edit, setEdit] = useState<any>(null);
  const sum = (s: string) => items.filter((x: any) => x.stage === s).reduce((a: number, x: any) => a + Number(x.value), 0);
  return <>
    <Title>{t('tool.deals', 'Brand deals')}</Title>
    <PageHeader title={t('tool.deals', 'Brand deals')} sub={t('tool.deals_sub', 'Track every collab — from Kuyoto or outside — in one pipeline.')} actions={<Button icon="plus" onClick={() => setEdit({ brand_name: '', value: '', stage: 'lead', source: 'outside', next_follow_up: '', notes: '' })}>{t('tool.new_deal', 'New deal')}</Button>} />
    <ToolNav active="deals" />
    <div className="-mx-4 px-4 overflow-x-auto"><div className="grid grid-flow-col auto-cols-[minmax(220px,1fr)] gap-3 min-w-max 2xl:min-w-0">{STAGES.map((s) => <section key={s} className="rounded-lg border border-line bg-surface2/60 p-3 min-h-[220px]">
      <h2 className="flex justify-between text-sm font-semibold px-1 capitalize">{t('tool.dl_' + s, s)}<span className="text-muted tabular-nums">₹{sum(s).toLocaleString('en-IN')}</span></h2>
      <div className="space-y-2 mt-3">{items.filter((x: any) => x.stage === s).map((x: any) => <button key={x.id} onClick={() => setEdit(x)} className="block w-full text-left rounded-md border border-line bg-bg p-3 hover:border-linestrong">
        <div className="text-sm font-medium">{x.brand_name}</div><div className="flex justify-between text-xs text-muted mt-1"><span>{x.source === 'kuyoto' ? 'Kuyoto' : t('tool.outside', 'Outside')}</span><b className="text-ink tabular-nums">₹{Number(x.value).toLocaleString('en-IN')}</b></div>
        {x.next_follow_up && <div className="text-[11px] text-warning mt-1.5"><I n="bell" /> {x.next_follow_up}</div>}</button>)}</div></section>)}</div></div>
    {kuyoto.length > 0 && <Card className="mt-8" pad={false}><div className="p-5 pb-2"><h2 className="font-display text-lg font-bold">{t('tool.kuyoto_deals', 'Your Kuyoto bookings')}</h2></div>
      <div className="divide-y divide-line">{kuyoto.slice(0, 12).map((b: any) => <Link key={b.id} href={`/creator/bookings/${b.id}`} className="flex justify-between items-center px-5 py-3 hover:bg-surface2 text-sm"><span>{b.brand} · {b.title}</span><span className="flex items-center gap-3"><b className="tabular-nums">₹{b.value.toLocaleString('en-IN')}</b><StateBadge s={b.state} /></span></Link>)}</div></Card>}
    {edit && <DealModal item={edit} onClose={() => setEdit(null)} />}
  </>;
}

function DealModal({ item, onClose }: any) {
  const t = useT();
  const f = useForm<any>({ ...item, next_follow_up: item.next_follow_up?.slice?.(0, 10) ?? '' });
  const save = () => item.id ? f.put(`/creator/tool/deals/${item.id}`, { preserveScroll: true, onSuccess: onClose }) : f.post('/creator/tool/deals', { preserveScroll: true, onSuccess: onClose });
  return <Modal open onClose={onClose} title={item.id ? item.brand_name : t('tool.new_deal', 'New deal')} footer={<>{item.id && <Button variant="ghost" className="mr-auto text-danger" onClick={async () => (await confirm(t('common.delete_q', 'Delete?'), '', { danger: true })) && router.delete(`/creator/tool/deals/${item.id}`, { preserveScroll: true, onSuccess: onClose })}>{t('common.delete', 'Delete')}</Button>}<Button loading={f.processing} onClick={save}>{t('common.save', 'Save')}</Button></>}>
    <div className="grid gap-4 sm:grid-cols-2">
      <Field label={t('tool.brand', 'Brand')} error={f.errors.brand_name} className="sm:col-span-2"><Input value={f.data.brand_name} onChange={(e: any) => f.setData('brand_name', e.target.value)} /></Field>
      <Field label={t('tool.value', 'Deal value')}><Input inputMode="numeric" prefix="₹" value={f.data.value} onChange={(e: any) => f.setData('value', e.target.value.replace(/[^\d.]/g, ''))} /></Field>
      <Field label={t('tool.stage', 'Stage')}><Select value={f.data.stage} onChange={(e: any) => f.setData('stage', e.target.value)} options={STAGES} /></Field>
      <Field label={t('tool.source', 'Source')}><Select value={f.data.source} onChange={(e: any) => f.setData('source', e.target.value)} options={{ outside: t('tool.outside', 'Outside Kuyoto'), kuyoto: 'Kuyoto' }} /></Field>
      <Field label={t('tool.follow', 'Follow up on')}><Input type="date" value={f.data.next_follow_up} onChange={(e: any) => f.setData('next_follow_up', e.target.value)} /></Field>
      <Field label={t('tool.notes', 'Notes')} className="sm:col-span-2"><Textarea rows={4} value={f.data.notes ?? ''} onChange={(e: any) => f.setData('notes', e.target.value)} /></Field>
    </div>
  </Modal>;
}
