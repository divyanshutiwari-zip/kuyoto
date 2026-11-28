import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { BarList, LineChart, daySeries } from '@/Components/Charts';
import { Badge, Button, Card, Field, Input, Modal, PageHeader, Pagination, Select, Stat, Title } from '@/Components/ui';
import { r } from '@/lib/route';
import { useAdmin } from '@/Layouts/AdminShell';

export default function Waitlist({ items, stats, cities, daily, top, nextBatch, filters }: any) {
  const { can } = useAdmin();
  const [inv, setInv] = useState(false);
  const f = useForm({ count: 100, role: '', city: '' });
  const go = (p: any) => router.get(r('admin.waitlist'), { ...filters, ...p }, { preserveState: true, replace: true });
  return <>
    <Title>Waitlist</Title>
    <PageHeader title="Waitlist" sub="Turn on “Waitlist mode” in Feature flags to put the waitlist page on the homepage." actions={<><Button size="sm" variant="ghost" href={r('admin.waitlist.export')} external icon="download">CSV</Button>{can('growth.edit') && <Button size="sm" icon="paper-plane" onClick={() => setInv(true)}>Invite batch #{nextBatch}</Button>}</>} />
    <div className="grid grid-cols-2 lg:grid-cols-6 gap-3 mb-6"><Stat label="Total" value={stats.total} /><Stat label="Creators" value={stats.creators} /><Stat label="Brands" value={stats.brands} /><Stat label="Today" value={'+' + stats.today} /><Stat label="Via referral" value={stats.referred} /><Stat label="Invited" value={stats.invited} /></div>
    <div className="grid gap-4 lg:grid-cols-3 mb-6">
      <Card className="lg:col-span-2"><h2 className="font-display font-bold mb-3">Sign-ups (30 days)</h2><LineChart data={daySeries(daily, 30)} height={180} /></Card>
      <Card><h2 className="font-display font-bold mb-3">Top cities</h2><BarList items={Object.entries(cities).map(([k, v]: any) => ({ label: k, value: Number(v) }))} /></Card>
    </div>
    <div className="flex flex-wrap gap-2 mb-3"><Select value={filters.role ?? ''} onChange={(e: any) => go({ role: e.target.value })} placeholder="All roles" options={{ creator: 'Creators', brand: 'Brands' }} className="h-9 w-auto" />
      <Select value={filters.invited ?? ''} onChange={(e: any) => go({ invited: e.target.value })} placeholder="Invited: any" options={{ 1: 'Invited', 0: 'Not invited' }} className="h-9 w-auto" />
      <form onSubmit={(e: any) => { e.preventDefault(); go({ q: e.target.q.value }); }}><Input name="q" defaultValue={filters.q} placeholder="Name, email, @insta" className="h-9 w-56" /></form></div>
    <div className="card overflow-x-auto" style={{ padding: 0 }}><table className="table-k"><thead><tr><th>#</th><th>Name</th><th>Role</th><th>City</th><th>Instagram</th><th className="text-right">Referrals</th><th>Batch</th><th>Joined</th></tr></thead>
      <tbody>{items.data.map((e: any, i: number) => <tr key={e.id}><td className="text-muted tabular-nums">{(items.from ?? 1) + i}</td><td><div className="font-medium">{e.name}</div><div className="text-xs text-muted">{e.email}{e.phone && ` · ${e.phone}`}</div></td><td><Badge tone={e.role === 'creator' ? 'brand' : 'info'}>{e.role}</Badge></td>
        <td>{e.city ?? '—'}</td><td>{e.instagram ? <a href={`https://instagram.com/${e.instagram}`} target="_blank" rel="noopener" className="text-brandink">@{e.instagram}</a> : '—'}</td><td className="text-right tabular-nums">{e.referrals}</td><td>{e.batch ? `#${e.batch}` : '—'}{e.invited && <span className="text-xs text-success ml-1">✓</span>}</td><td className="text-muted">{e.at}</td></tr>)}</tbody></table></div>
    <Pagination links={items.links} />
    <Card className="mt-6"><h2 className="font-display font-bold mb-3">Top inviters</h2><div className="grid sm:grid-cols-2 gap-x-8">{top.map((x: any, i: number) => <div key={i} className="flex justify-between text-sm py-1"><span>{i + 1}. {x.name} <span className="text-muted">{x.city}</span></span><b>{x.referrals_count}</b></div>)}</div></Card>
    <Modal open={inv} onClose={() => setInv(false)} title={`Invite batch #${nextBatch}`} footer={<Button loading={f.processing} onClick={() => f.post(r('admin.waitlist.invite'), { preserveScroll: true, onSuccess: () => setInv(false) })}>Send invites</Button>}>
      <p className="text-sm text-muted mb-4">Invites the top people in line (best position first) by email with a sign-up link. Edit the email in Notification templates → waitlist.invited.</p>
      <div className="grid sm:grid-cols-3 gap-3"><Field label="How many"><Input type="number" value={f.data.count} onChange={(e: any) => f.setData('count', Number(e.target.value))} /></Field>
        <Field label="Role"><Select value={f.data.role} onChange={(e: any) => f.setData('role', e.target.value)} placeholder="Both" options={{ creator: 'Creators', brand: 'Brands' }} /></Field>
        <Field label="City" optional><Input value={f.data.city} onChange={(e: any) => f.setData('city', e.target.value)} /></Field></div>
    </Modal>
  </>;
}
