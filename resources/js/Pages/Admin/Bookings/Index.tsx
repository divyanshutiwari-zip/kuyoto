import { router } from '@inertiajs/react';
import { useState } from 'react';
import { StateBadge } from '@/Components/booking';
import { Empty, I, Input, PageHeader, Pagination, Title } from '@/Components/ui';
import { cx, rupees } from '@/lib/format';
import { r } from '@/lib/route';

export default function BookingsIndex({ items, states, filters, counts }: any) {
  const [q, setQ] = useState(filters.q ?? '');
  const go = (p: any) => router.get(r('admin.bookings'), { ...filters, ...p }, { preserveState: true, replace: true });
  return <>
    <Title>Bookings</Title>
    <PageHeader title="Bookings" actions={<form onSubmit={(e) => { e.preventDefault(); go({ q }); }} className="relative"><I n="magnifying-glass" className="absolute left-3 top-1/2 -translate-y-1/2 text-muted text-xs" /><Input value={q} onChange={(e: any) => setQ(e.target.value)} placeholder="ID or title" className="pl-8 h-9 w-64" /></form>} />
    <div className="scroll-x gap-2 mb-4"><button onClick={() => go({ state: '' })} className={cx('chip shrink-0', !filters.state && 'chip-on')}>All</button>{states.map((s: string) => <button key={s} onClick={() => go({ state: s })} className={cx('chip shrink-0', filters.state === s && 'chip-on')}>{s.replace(/_/g, ' ')}{counts[s] ? <span className="badge badge-muted">{counts[s]}</span> : null}</button>)}</div>
    {items.data.length === 0 ? <Empty icon="calendar-check" title="No bookings" /> : <div className="card overflow-x-auto" style={{ padding: 0 }}><table className="table-k">
      <thead><tr><th>Booking</th><th>Brand</th><th>Creator</th><th className="text-right">Rate</th><th className="text-right">Brand paid</th><th className="text-right">Revenue</th><th>State</th><th>Created</th></tr></thead>
      <tbody>{items.data.map((b: any) => <tr key={b.id} className="cursor-pointer" onClick={() => router.visit(r('admin.bookings.show', { booking: b.id }))}><td><div className="font-medium">{b.title}</div><div className="text-[11px] text-muted font-mono">{b.id}</div></td>
        <td>{b.brand}</td><td>{b.creator}</td><td className="text-right tabular-nums">{rupees(b.rate)}</td><td className="text-right tabular-nums">{b.total ? rupees(b.total) : '—'}</td><td className="text-right tabular-nums text-brandink">{b.revenue ? rupees(b.revenue) : '—'}</td><td><StateBadge s={b.state} /></td><td className="text-muted">{b.at}</td></tr>)}</tbody></table></div>}
    <Pagination links={items.links} />
  </>;
}
