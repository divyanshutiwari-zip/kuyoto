import { Link, router } from '@inertiajs/react';
import { StateBadge } from '@/Components/booking';
import { BarList, LineChart, daySeries } from '@/Components/Charts';
import { Card, I, PageHeader, Segmented, Stat, Title } from '@/Components/ui';
import { useAdmin } from '@/Layouts/AdminShell';
import { compact, rupees } from '@/lib/format';
import { r } from '@/lib/route';

const pct = (a: number, b: number) => (b ? Math.round(((a - b) / b) * 100) : null);

export default function Dashboard({ range, kpis: k, previous: p, series, queues, cityHeat, topEarners, categoryRevenue, recentBookings, waitlist }: any) {
  const { can, admin } = useAdmin();
  const q = queues.filter((x: any) => can(x.can));
  return <>
    <Title>Dashboard</Title>
    <PageHeader title={`Hello, ${admin.name?.split(' ')[0] ?? 'there'}`} sub="Everything happening on Kuyoto right now."
      actions={<Segmented value={String(range)} onChange={(v) => router.get(r('admin.dashboard'), { range: v }, { preserveState: true })} options={[{ value: '7', label: '7d' }, { value: '30', label: '30d' }, { value: '90', label: '90d' }, { value: '365', label: '1y' }]} />} />
    {q.some((x: any) => x.count > 0) && <div className="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-2 mb-6">{q.filter((x: any) => x.count > 0).map((x: any) => <Link key={x.key} href={r(x.route, x.params)} className="card p-3.5 flex items-center gap-3 hover:border-accent">
      <span className="size-9 grid place-items-center rounded-full bg-accent/15 text-accent"><I n={x.icon} /></span><div><div className="font-display text-xl font-bold leading-none">{x.count}</div><div className="text-xs text-muted mt-1">{x.label}</div></div></Link>)}</div>}
    <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
      <Stat label="GMV" value={rupees(k.gmv)} trend={pct(k.gmv, p.gmv)} icon="indian-rupee-sign" />
      <Stat label="Platform revenue" value={rupees(k.revenue)} trend={pct(k.revenue, p.revenue)} hint={`take rate ${k.take_rate}%`} icon="sack-dollar" />
      <Stat label="Paid bookings" value={k.bookings_paid} trend={pct(k.bookings_paid, p.bookings_paid)} hint={`${k.conversion}% of ${k.booking_requests} requests`} icon="calendar-check" />
      <Stat label="New sign-ups" value={k.new_brands + k.new_creators} trend={pct(k.new_brands + k.new_creators, p.new_brands + p.new_creators)} hint={`${k.new_creators} creators · ${k.new_brands} brands`} icon="user-plus" />
      <Stat label="Active (30d)" value={compact(k.mau)} hint={`DAU ${k.dau}`} icon="users" />
      <Stat label="Repeat brands" value={k.repeat_rate + '%'} icon="rotate" />
      <Stat label="Refund rate" value={k.refund_rate + '%'} icon="rotate-left" />
      <Stat label="Waitlist" value={compact(waitlist.total)} hint={`+${waitlist.today} today`} icon="rocket" />
    </div>
    <div className="grid gap-4 lg:grid-cols-[2fr_1fr] mb-4">
      <Card><div className="flex justify-between mb-3"><h2 className="font-display font-bold">GMV</h2><span className="text-sm text-muted">{range > 90 ? 'last 90 days' : `last ${range} days`}</span></div><LineChart data={daySeries(series.gmv, Math.min(range, 90))} format={(v) => rupees(v)} height={220} /></Card>
      <Card><h2 className="font-display font-bold mb-3">Brand sign-ups</h2><LineChart data={daySeries(series.signups, Math.min(range, 90))} tone="accent" height={220} /></Card>
    </div>
    <div className="grid gap-4 lg:grid-cols-3">
      <Card><h2 className="font-display font-bold mb-4">Top cities by GMV</h2><BarList items={cityHeat.map((c: any) => ({ label: c.city, value: Number(c.gmv), hint: `${c.bookings}` }))} format={(v) => rupees(v)} /></Card>
      <Card><h2 className="font-display font-bold mb-4">Revenue by category</h2><BarList items={categoryRevenue.map((c: any) => ({ label: c.name, value: Number(c.revenue) }))} format={(v) => rupees(v)} tone="pop" /></Card>
      <Card><h2 className="font-display font-bold mb-4">Top earning creators</h2><BarList items={topEarners.map((c: any) => ({ label: c.name, value: Number(c.earned) }))} format={(v) => rupees(v)} tone="accent" /></Card>
    </div>
    {can('bookings.view') && <Card className="mt-4" pad={false}><div className="flex justify-between items-center p-5 pb-3"><h2 className="font-display font-bold">Latest bookings</h2><Link href={r('admin.bookings')} className="text-sm text-brandink">All bookings</Link></div>
      <div className="overflow-x-auto"><table className="table-k"><thead><tr><th>Booking</th><th>Brand</th><th>Creator</th><th className="text-right">Rate</th><th>State</th><th>When</th></tr></thead>
        <tbody>{recentBookings.map((b: any) => <tr key={b.id} className="cursor-pointer" onClick={() => router.visit(r('admin.bookings.show', b.id))}><td className="font-medium">{b.title}</td><td>{b.brand}</td><td>{b.creator}</td><td className="text-right tabular-nums">{rupees(b.amount)}</td><td><StateBadge s={b.state} /></td><td className="text-muted">{b.at}</td></tr>)}</tbody></table></div></Card>}
  </>;
}
