import { router } from '@inertiajs/react';
import { useState } from 'react';
import { BarList, LineChart, daySeries } from '@/Components/Charts';
import { Button, Card, Input, PageHeader, Stat, Title } from '@/Components/ui';
import { rupees } from '@/lib/format';
import { r } from '@/lib/route';

export default function Analytics({ from, to, kpis: k, series, funnel, cityHeat, categoryRevenue, topEarners, sources = [], wizard = [] }: any) {
  const [f, setF] = useState(from), [t, setT] = useState(to);
  const days = Math.max(1, Math.round((new Date(to).getTime() - new Date(from).getTime()) / 864e5) + 1);
  const top = Math.max(1, funnel[0]?.value ?? 1);
  return <>
    <Title>Analytics</Title>
    <PageHeader title="Analytics" actions={<div className="flex flex-wrap gap-2 items-center [&_input]:w-36"><Input type="date" value={f} onChange={(e: any) => setF(e.target.value)} className="h-9" /><span className="text-muted">→</span><Input type="date" value={t} onChange={(e: any) => setT(e.target.value)} className="h-9" /><Button size="sm" onClick={() => router.get(r('admin.analytics'), { from: f, to: t })}>Apply</Button></div>} />
    <div className="grid grid-cols-2 lg:grid-cols-6 gap-3 mb-6">
      <Stat label="GMV" value={rupees(k.gmv)} /><Stat label="Revenue" value={rupees(k.revenue)} /><Stat label="Take rate" value={k.take_rate + '%'} /><Stat label="Paid bookings" value={k.bookings_paid} /><Stat label="Conversion" value={k.conversion + '%'} /><Stat label="Failed payments" value={k.failed_payments} />
    </div>
    <div className="grid gap-4 lg:grid-cols-2 mb-4">
      {Object.entries({ gmv: 'GMV', revenue: 'Revenue', bookings: 'Booking requests', signups: 'Brand sign-ups' }).map(([key, label]) => <Card key={key}><h2 className="font-display font-bold mb-3">{label}</h2><LineChart data={daySeries(series[key], days)} format={['gmv', 'revenue'].includes(key) ? (v) => rupees(v) : String} height={180} /></Card>)}
    </div>
    <div className="grid gap-4 lg:grid-cols-3">
      <Card><h2 className="font-display font-bold mb-4">Booking funnel</h2><ol className="space-y-3">{funnel.map((s: any, i: number) => <li key={i}><div className="flex justify-between text-sm mb-1"><span>{s.label}</span><b className="tabular-nums">{s.value}{i > 0 && funnel[i - 1].value ? <span className="text-muted font-normal ml-2 text-xs">{Math.round(s.value / funnel[i - 1].value * 100)}%</span> : null}</b></div>
        <div className="h-3 rounded-full bg-surface2"><div className="h-full rounded-full bg-brand" style={{ width: (s.value / top) * 100 + '%' }} /></div></li>)}</ol></Card>
      <Card><h2 className="font-display font-bold mb-4">Cities</h2><BarList items={cityHeat.map((c: any) => ({ label: c.city, value: Number(c.gmv) }))} format={(v) => rupees(v)} /></Card>
      <Card><h2 className="font-display font-bold mb-4">Categories</h2><BarList items={categoryRevenue.map((c: any) => ({ label: c.name, value: Number(c.revenue), hint: c.bookings + ' bk' }))} format={(v) => rupees(v)} tone="pop" /></Card>
    </div>
    <div className="grid gap-4 lg:grid-cols-2 mt-4">
      <Card><h2 className="font-display font-bold">Where people come from</h2><p className="text-xs text-muted mb-4">First visit source (UTM tags or referring site), credited to signups and booking requests in this period. Add <code>?utm_source=instagram&amp;utm_campaign=diwali</code> to your links.</p>
        {sources.length === 0 ? <p className="text-sm text-muted">No data yet.</p> : <table className="table-k"><thead><tr><th>Source</th><th className="text-right">Sign-ups</th><th className="text-right">Booking requests</th></tr></thead>
          <tbody>{sources.map((s: any) => <tr key={s.source}><td className="capitalize">{s.source}{s.medium && <span className="text-muted text-xs"> · {s.medium}</span>}</td><td className="text-right tabular-nums">{s.signups}</td><td className="text-right tabular-nums">{s.bookings}</td></tr>)}</tbody></table>}</Card>
      <Card><h2 className="font-display font-bold">Booking sheet drop-off</h2><p className="text-xs text-muted mb-4">How many brands reach each step of the 4-step booking sheet. A big drop shows which step to simplify.</p>
        <ol className="space-y-3">{wizard.map((s: any, i: number) => { const t = Math.max(1, wizard[0]?.value ?? 1); return <li key={i}><div className="flex justify-between text-sm mb-1"><span>{i + 1}. {s.label}</span><b className="tabular-nums">{s.value}{i > 0 && wizard[i - 1].value ? <span className="text-muted font-normal ml-2 text-xs">{Math.round(s.value / wizard[i - 1].value * 100)}%</span> : null}</b></div>
          <div className="h-3 rounded-full bg-surface2"><div className="h-full rounded-full bg-accent" style={{ width: Math.min(100, (s.value / t) * 100) + '%' }} /></div></li>; })}</ol></Card>
    </div>
  </>;
}
