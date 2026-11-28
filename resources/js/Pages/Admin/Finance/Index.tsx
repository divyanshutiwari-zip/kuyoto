import { Link, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Donut } from '@/Components/Charts';
import { Button, Card, Field, Input, PageHeader, Select, Stat, Textarea, Title } from '@/Components/ui';
import { RelationSelect } from '@/Components/admin/Fields';
import { api } from '@/lib/http';
import { rupees } from '@/lib/format';
import { r } from '@/lib/route';
import { useAdmin } from '@/Layouts/AdminShell';

export default function FinanceIndex({ balances, month, revenueSplit, pendingPayouts, dues, refunds }: any) {
  const { can } = useAdmin();
  const tones = ['brand', 'accent', 'pop', 'info'];
  return <>
    <Title>Finance</Title>
    <PageHeader title="Finance" sub="Double-entry ledger — every rupee has two sides." actions={<><Button size="sm" variant="ghost" href={r('admin.finance.ledger')} icon="book">Ledger</Button><Button size="sm" variant="ghost" href={r('admin.r.index', { resource: 'payment' })} icon="credit-card">Payments</Button><Button size="sm" variant="ghost" href={r('admin.r.index', { resource: 'invoice' })} icon="file-invoice">Invoices</Button><Button size="sm" variant="soft" href={r('admin.finance.tds')} external icon="download">TDS CSV</Button></>} />
    <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6"><Stat label="Collected (month)" value={rupees(month.collected)} icon="arrow-down" /><Stat label="Revenue (month)" value={rupees(month.revenue)} icon="sack-dollar" tone="brand" /><Stat label="Paid out (month)" value={rupees(month.payouts)} icon="arrow-up" /><Stat label="Refunded (month)" value={rupees(month.refunded)} icon="rotate-left" /></div>
    <div className="grid gap-4 lg:grid-cols-3 mb-4">
      <Card><h2 className="font-display font-bold mb-4">Revenue mix (90 days)</h2><Donut parts={Object.entries(revenueSplit).map(([k, v]: any, i) => ({ label: k.replace('_revenue', ''), value: Number(v), tone: tones[i % 4] }))} /></Card>
      <Card><h2 className="font-display font-bold mb-2">Payout queue</h2><div className="font-display text-3xl font-bold">{rupees(pendingPayouts.amount)}</div><div className="text-sm text-muted">{pendingPayouts.count} requests waiting</div><Button size="sm" className="mt-4" href={r('admin.finance.payouts')}>Review payouts</Button></Card>
      <Card><h2 className="font-display font-bold mb-2">Offline commission dues</h2><div className="font-display text-3xl font-bold">{rupees(dues.amount)}</div><div className="text-sm text-muted">{dues.count} creators owe commission</div></Card>
    </div>
    <div className="grid gap-4 lg:grid-cols-2">
      <Card pad={false}><div className="p-5 pb-2 font-display font-bold">Account balances</div><div className="overflow-x-auto"><table className="table-k"><tbody>{balances.map((b: any) => <tr key={b.account}><td>{b.label}<div className="text-[11px] text-muted font-mono">{b.account}</div></td><td className="text-right tabular-nums font-semibold">{rupees(b.balance)}</td>
        <td className="text-right"><Link href={r('admin.finance.ledger') + '?account=' + b.account} className="text-xs text-brandink">entries</Link></td></tr>)}</tbody></table></div></Card>
      <div className="space-y-4"><Calculator />{can('finance.act') && <Adjust />}</div>
    </div>
  </>;
}

function Calculator() {
  const [rate, setRate] = useState('1000');
  const [b, setB] = useState<any>(null);
  useEffect(() => { const h = setTimeout(() => api(r('admin.finance.calculator') + '?rate=' + (rate || 0)).then((x) => setB(x.breakdown)).catch(() => {}), 250); return () => clearTimeout(h); }, [rate]);
  return <Card><h2 className="font-display font-bold mb-3">Price calculator (current rules)</h2><Field label="Creator rate (₹)"><Input inputMode="numeric" prefix="₹" value={rate} onChange={(e: any) => setRate(e.target.value.replace(/\D/g, ''))} /></Field>
    {b && <dl className="grid grid-cols-2 gap-2 text-sm mt-4">{[['Brand pays', b.brand_pays_total], ['Creator gets', b.influencer_net_payout], ['Markup', b.brand_markup], ['Platform fee', b.platform_fee], ['GST', b.gst_on_fees], ['Commission', b.influencer_commission], ['Kuyoto revenue', b.platform_revenue]].map(([k, v]: any) => <div key={k} className="flex justify-between rounded-xs bg-surface2 px-3 py-1.5"><dt className="text-muted">{k}</dt><dd className="tabular-nums font-medium">{rupees(v)}</dd></div>)}</dl>}
    <p className="text-xs text-muted mt-3">Edit rules in Settings → Commission & fees or per city/category/creator in <Link href={r('admin.r.index', { resource: 'commission-rule' })} className="text-brandink">Commission rules</Link>.</p></Card>;
}

function Adjust() {
  const f = useForm({ owner_type: 'influencer', owner_id: null as any, direction: 'credit', amount: '', reason: '' });
  return <Card><h2 className="font-display font-bold mb-3">Manual wallet adjustment</h2><div className="grid sm:grid-cols-2 gap-3">
    <Field label="Who"><Select value={f.data.owner_type} onChange={(e: any) => f.setData({ ...f.data, owner_type: e.target.value, owner_id: null })} options={{ influencer: 'Creator', user: 'Brand' }} /></Field>
    <Field label="Account"><RelationSelect key={f.data.owner_type} endpoint={f.data.owner_type === 'user' ? 'brands' : 'creators'} value={f.data.owner_id} onChange={(v) => f.setData('owner_id', v)} /></Field>
    <Field label="Direction"><Select value={f.data.direction} onChange={(e: any) => f.setData('direction', e.target.value)} options={{ credit: 'Credit (+)', debit: 'Debit (−)' }} /></Field>
    <Field label="Amount" error={f.errors.amount}><Input inputMode="numeric" prefix="₹" value={f.data.amount} onChange={(e: any) => f.setData('amount', e.target.value.replace(/[^\d.]/g, ''))} /></Field>
    <Field label="Reason (audited)" className="sm:col-span-2" error={f.errors.reason}><Input value={f.data.reason} onChange={(e: any) => f.setData('reason', e.target.value)} /></Field></div>
    <Button className="mt-4" size="sm" loading={f.processing} disabled={!f.data.owner_id || !f.data.amount || !f.data.reason} onClick={() => f.post(r('admin.finance.adjust'), { preserveScroll: true, onSuccess: () => f.reset() })}>Apply</Button></Card>;
}
