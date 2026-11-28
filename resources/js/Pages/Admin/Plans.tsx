import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { LocaleTabs } from '@/Components/admin/Fields';
import { Badge, Button, Card, Field, Input, Modal, PageHeader, Segmented, Select, Textarea, Title, Toggle } from '@/Components/ui';
import { rupees } from '@/lib/format';
import { r } from '@/lib/route';
import { useAdmin } from '@/Layouts/AdminShell';

export default function Plans({ plans, catalog, locales }: any) {
  const { can } = useAdmin();
  const [aud, setAud] = useState('creator');
  const [edit, setEdit] = useState<any>(null);
  return <>
    <Title>Plans</Title>
    <PageHeader title="Plans & entitlements" sub="Price, trial and every limit for creators and brands." actions={can('plans.edit') && <Button icon="plus" onClick={() => setEdit({ slug: '', name: { en: '' }, description: { en: '' }, audience: aud, price: 0, interval: 'month', trial_days: 0, badge: '', is_active: true, is_default: false, sort: 0, entitlements: {} })}>New plan</Button>} />
    <Segmented value={aud} onChange={setAud} options={[{ value: 'creator', label: 'Creators' }, { value: 'brand', label: 'Brands' }]} className="mb-5" />
    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">{plans.filter((p: any) => p.audience === aud).map((p: any) => <Card key={p.id} className={p.is_active ? '' : 'opacity-60'}>
      <div className="flex justify-between"><h2 className="font-display text-lg font-bold">{p.name?.en}</h2><div className="flex gap-1">{p.is_default && <Badge tone="brand">default</Badge>}{p.badge && <Badge tone="accent">{p.badge}</Badge>}</div></div>
      <div className="font-display text-3xl font-extrabold mt-2">{p.price ? rupees(p.price) : 'Free'}<span className="text-sm text-muted font-body font-normal">{p.price ? '/' + p.interval : ''}</span></div>
      <div className="text-sm text-muted">{p.subscribers} active · {p.trial_days ? `${p.trial_days}-day trial` : 'no trial'}</div>
      <ul className="mt-4 space-y-1 text-sm">{Object.entries(p.entitlements).map(([k, v]: any) => <li key={k} className="flex justify-between gap-2"><span className="text-muted truncate">{catalog[p.audience]?.[k]?.[0] ?? k}</span><b>{v === '-1' ? '∞' : v}</b></li>)}</ul>
      {can('plans.edit') && <Button size="sm" variant="soft" className="mt-4" onClick={() => setEdit({ ...p, price: p.price / 100 })}>Edit</Button>}
    </Card>)}</div>
    {edit && <PlanForm plan={edit} catalog={catalog} locales={locales} onClose={() => setEdit(null)} />}
  </>;
}

function PlanForm({ plan, catalog, locales, onClose }: any) {
  const f = useForm<any>({ ...plan, entitlements: { ...plan.entitlements } });
  const [loc, setLoc] = useState('en');
  const cat = catalog[f.data.audience] || {};
  const save = () => plan.id ? f.put(r('admin.plans.update', { plan: plan.id }), { preserveScroll: true, onSuccess: onClose }) : f.post(r('admin.plans.store'), { preserveScroll: true, onSuccess: onClose });
  return <Modal open onClose={onClose} title={plan.id ? 'Edit plan' : 'New plan'} size="xl" footer={<Button loading={f.processing} onClick={save}>Save plan</Button>}>
    <div className="grid gap-4 sm:grid-cols-3">
      <Field label={<span className="flex justify-between w-full">Name<LocaleTabs locales={locales} value={loc} onChange={setLoc} /></span>} error={f.errors['name.en']} className="sm:col-span-2"><Input value={f.data.name?.[loc] ?? ''} onChange={(e: any) => f.setData('name', { ...f.data.name, [loc]: e.target.value })} /></Field>
      <Field label="Slug" error={f.errors.slug}><Input value={f.data.slug} onChange={(e: any) => f.setData('slug', e.target.value.toLowerCase().replace(/[^a-z0-9-]/g, '-'))} /></Field>
      <Field label="Description" className="sm:col-span-3"><Textarea rows={2} value={f.data.description?.[loc] ?? ''} onChange={(e: any) => f.setData('description', { ...f.data.description, [loc]: e.target.value })} /></Field>
      <Field label="Audience"><Select value={f.data.audience} onChange={(e: any) => f.setData('audience', e.target.value)} options={{ creator: 'Creators', brand: 'Brands' }} /></Field>
      <Field label="Price (₹)" error={f.errors.price}><Input type="number" value={f.data.price} onChange={(e: any) => f.setData('price', e.target.value)} /></Field>
      <Field label="Billing"><Select value={f.data.interval} onChange={(e: any) => f.setData('interval', e.target.value)} options={{ month: 'Monthly', year: 'Yearly', once: 'One-time' }} /></Field>
      <Field label="Trial days"><Input type="number" value={f.data.trial_days} onChange={(e: any) => f.setData('trial_days', e.target.value)} /></Field>
      <Field label="Badge" optional><Input value={f.data.badge ?? ''} onChange={(e: any) => f.setData('badge', e.target.value)} placeholder="Popular" /></Field>
      <Field label="Order"><Input type="number" value={f.data.sort ?? 0} onChange={(e: any) => f.setData('sort', e.target.value)} /></Field>
      <Toggle checked={f.data.is_active} onChange={(v) => f.setData('is_active', v)} label="On sale" /><Toggle checked={f.data.is_default} onChange={(v) => f.setData('is_default', v)} label="Default plan for new accounts" />
    </div>
    <h3 className="font-display font-bold mt-6 mb-1">Entitlements</h3><p className="text-xs text-muted mb-3">Numbers: −1 = unlimited, 0 = off. Leave empty to remove.</p>
    <div className="grid gap-3 sm:grid-cols-2">{Object.entries(cat).map(([k, [label, type]]: any) => <Field key={k} label={label}>{type === 'bool'
      ? <Select value={f.data.entitlements[k] ?? ''} onChange={(e: any) => f.setData('entitlements', { ...f.data.entitlements, [k]: e.target.value })} placeholder="—" options={{ 1: 'Yes', 0: 'No' }} />
      : <Input value={f.data.entitlements[k] ?? ''} onChange={(e: any) => f.setData('entitlements', { ...f.data.entitlements, [k]: e.target.value })} suffix={type === 'percent' ? '%' : undefined} />}</Field>)}</div>
  </Modal>;
}
