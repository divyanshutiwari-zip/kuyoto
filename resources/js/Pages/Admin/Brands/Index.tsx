import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Avatar, Badge, Empty, I, Input, PageHeader, Pagination, Tabs, Title } from '@/Components/ui';
import { stateTone } from '@/lib/format';
import { r } from '@/lib/route';

export default function BrandsIndex({ items, filters, counts }: any) {
  const [q, setQ] = useState(filters.q ?? '');
  const go = (p: any) => router.get(r('admin.brands'), { ...filters, ...p }, { preserveState: true, replace: true });
  return <>
    <Title>Brands</Title>
    <PageHeader title="Brands & businesses" sub={`${counts.all} total`} />
    <Tabs value={filters.status ?? ''} onChange={(v) => go({ status: v })} tabs={[{ value: '', label: 'All', count: counts.all }, { value: 'active', label: 'Active', count: counts.active }, { value: 'suspended', label: 'Suspended', count: counts.suspended }]} className="mb-4" />
    <form onSubmit={(e) => { e.preventDefault(); go({ q }); }} className="relative max-w-md mb-4"><I n="magnifying-glass" className="absolute left-3 top-1/2 -translate-y-1/2 text-muted text-xs" /><Input value={q} onChange={(e: any) => setQ(e.target.value)} placeholder="Business, name, email, phone, GSTIN" className="pl-8 h-9" /></form>
    {items.data.length === 0 ? <Empty icon="store" title="No brands match" /> : <div className="card overflow-x-auto" style={{ padding: 0 }}><table className="table-k">
      <thead><tr><th>Business</th><th>Contact</th><th>Type</th><th>City</th><th className="text-right">Bookings</th><th>Status</th><th>Joined</th></tr></thead>
      <tbody>{items.data.map((b: any) => <tr key={b.id} className="cursor-pointer" onClick={() => router.visit(r('admin.brands.show', { user: b.id }))}>
        <td><div className="flex items-center gap-3"><Avatar src={b.logo} name={b.business || b.name} size={34} /><span className="font-medium">{b.business || b.name}</span></div></td>
        <td><div>{b.name}</div><div className="text-xs text-muted">{b.email}</div></td><td className="capitalize text-muted">{(b.type || '').replace('_', ' ')}</td><td>{b.city ?? '—'}</td><td className="text-right tabular-nums">{b.bookings}</td><td><Badge tone={stateTone(b.status)}>{b.status}</Badge></td><td className="text-muted">{b.joined}</td></tr>)}</tbody></table></div>}
    <Pagination links={items.links} />
  </>;
}
