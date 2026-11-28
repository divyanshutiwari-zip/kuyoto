import { useState } from 'react';
import { Badge, Button, Card, Empty, Input, PageHeader, Pagination, Stat, Title } from '@/Components/ui';
import { api } from '@/lib/http';
import { pay } from '@/lib/checkout';
import { rupees, stateTone } from '@/lib/format';
import { toast } from '@/lib/swal';
import { useT } from '@/lib/i18n';

export default function Wallet({ balance, pending, transactions, payments, topup }: any) {
  const t = useT();
  const [amt, setAmt] = useState('');
  const [busy, setBusy] = useState(false);
  const add = async (v: number) => { setBusy(true); try { pay(await api('/app/wallet/topup', { body: { amount: v } })); } catch (e: any) { toast(e.message, 'error'); setBusy(false); } };
  return <>
    <Title>{t('nav.wallet', 'Wallet')}</Title>
    <PageHeader title={t('nav.wallet', 'Wallet')} sub={t('wallet.sub', 'Refunds and credits land here. Use them at checkout.')} />
    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 mb-6"><Stat label={t('wallet.balance', 'Balance')} value={rupees(balance)} icon="wallet" tone="brand" /><Stat label={t('wallet.pending', 'Pending')} value={rupees(pending)} icon="clock" />
      {topup.enabled && <Card className="p-4"><div className="text-sm text-muted mb-2">{t('wallet.add', 'Add money')}</div><div className="flex flex-wrap gap-2 mb-2">{topup.presets.map((p: number) => <Button key={p} size="sm" variant="soft" onClick={() => add(p / 100)} loading={busy}>{rupees(p)}</Button>)}</div>
        <div className="flex gap-2"><Input inputMode="numeric" prefix="₹" value={amt} onChange={(e: any) => setAmt(e.target.value.replace(/\D/g, ''))} /><Button onClick={() => add(Number(amt))} disabled={!amt} loading={busy}>{t('wallet.add_btn', 'Add')}</Button></div></Card>}</div>
    <div className="grid gap-6 lg:grid-cols-2">
      <section><h2 className="font-display text-lg font-bold mb-3">{t('wallet.activity', 'Activity')}</h2>
        {transactions.data.length === 0 ? <Empty icon="receipt" title={t('wallet.none', 'No activity yet')} /> : <div className="card divide-y divide-line" style={{ padding: 0 }}>{transactions.data.map((x: any, i: number) =>
          <div key={i} className="flex justify-between p-4 text-sm"><div><div className="font-medium capitalize">{x.reason.replace(/_/g, ' ')}</div><div className="text-xs text-muted">{x.at}</div></div><div className={`font-semibold tabular-nums ${x.type === 'credit' ? 'text-success' : ''}`}>{x.type === 'credit' ? '+' : '−'}{rupees(x.amount)}</div></div>)}</div>}
        <Pagination links={transactions.links} /></section>
      <section><h2 className="font-display text-lg font-bold mb-3">{t('wallet.payments', 'Payments')}</h2>
        {payments.length === 0 ? <Empty icon="credit-card" title={t('wallet.no_payments', 'No payments yet')} /> : <div className="card divide-y divide-line" style={{ padding: 0 }}>{payments.map((p: any) =>
          <div key={p.id} className="flex justify-between p-4 text-sm"><div><div className="font-medium capitalize">{p.for.replace('_', ' ')}</div><div className="text-xs text-muted">{p.at}{p.method && ` · ${p.method}`}</div></div><div className="text-right"><div className="font-semibold">{rupees(p.amount)}</div><Badge tone={stateTone(p.status)}>{p.status}</Badge></div></div>)}</div>}</section>
    </div>
  </>;
}
