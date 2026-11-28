import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Bars } from '@/Components/Charts';
import { Alert, Badge, Button, Card, Empty, Field, I, Input, Modal, PageHeader, Pagination, Segmented, Select, Stat, Title } from '@/Components/ui';
import { api } from '@/lib/http';
import { pay } from '@/lib/checkout';
import { rupees, stateTone } from '@/lib/format';
import { confirm, toast } from '@/lib/swal';
import { useT } from '@/lib/i18n';

export default function Earnings({ wallet, series, transactions, payouts, accounts, rules, needs, tds, addons = {} }: any) {
  const t = useT();
  const [withdraw, setWithdraw] = useState(false);
  const [addAcc, setAddAcc] = useState(false);
  const months = Array.from({ length: 12 }, (_, i) => { const d = new Date(); d.setMonth(d.getMonth() - 11 + i); const k = d.toISOString().slice(0, 7); return { label: d.toLocaleDateString('en-IN', { month: 'short' }), value: Number(series?.[k] ?? 0) / 100 }; });
  return <>
    <Title>{t('nav.earnings', 'Earnings')}</Title>
    <PageHeader title={t('nav.earnings', 'Earnings')} actions={<><span className="hidden" />{addons.certificate && <a href="/creator/earnings/certificate" className="btn btn-soft"><I n="file-lines" /> <span className="hidden sm:inline">{t('earn.certificate', 'Income certificate')}</span></a>}<Button icon="money-bill-transfer" onClick={() => setWithdraw(true)} disabled={wallet.available < rules.min}>{t('earn.withdraw', 'Withdraw')}</Button></>} />
    {needs.length > 0 && <Alert tone="warning" className="mb-5" title={t('earn.verify', 'Complete verification to withdraw')} action={<Button href="/creator/verification" size="sm">{t('verify.start', 'Verify')}</Button>}>{needs.map((n: string) => t('verify.type_' + n, n)).join(', ')}</Alert>}
    {wallet.dues > 0 && <Alert tone="danger" className="mb-5" title={t('earn.dues', 'Commission due: :a', { a: rupees(wallet.dues) })} action={<Button size="sm" onClick={async () => { try { pay(await api('/creator/earnings/dues', { body: {} })); } catch (e: any) { toast(e.message, 'error'); } }}>{t('earn.pay_dues', 'Pay now')}</Button>}>{t('earn.dues_text', 'From bookings marked as paid outside Kuyoto. New requests pause until this is cleared.')}</Alert>}
    <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-6">
      <Stat label={t('ch.available', 'Ready to withdraw')} value={rupees(wallet.available)} icon="wallet" tone="brand" hint={t('earn.min', 'Min payout :m', { m: rupees(rules.min) })} />
      <Stat label={t('ch.held', 'Held (in progress)')} value={rupees(wallet.pending)} icon="lock" hint={t('earn.held_hint', 'Released when brands approve')} />
      <Stat label={t('earn.tds', 'TDS rate')} value={rules.tds + '%'} icon="percent" hint={t('earn.tds_hint', 'Deducted on payouts, shown in your Form 16A data')} />
    </div>
    <div className="grid gap-6 lg:grid-cols-[1fr_360px]">
      <div className="space-y-6 min-w-0">
        <Card><h2 className="font-display text-lg font-bold mb-4">{t('earn.last12', 'Last 12 months')}</h2><Bars data={months} format={(v) => '₹' + v.toLocaleString('en-IN')} /></Card>
        <Card pad={false}><div className="p-5 pb-2"><h2 className="font-display text-lg font-bold">{t('earn.payouts', 'Payouts')}</h2></div>
          {payouts.length === 0 ? <p className="px-5 pb-5 text-sm text-muted">{t('earn.no_payouts', 'No payouts yet.')}</p>
            : <div className="overflow-x-auto"><table className="table-k"><thead><tr><th>{t('inv.date', 'Date')}</th><th className="text-right">{t('earn.amount', 'Amount')}</th><th className="text-right">TDS</th><th className="text-right">{t('earn.net', 'Net')}</th><th>{t('verify.status', 'Status')}</th></tr></thead>
              <tbody>{payouts.map((p: any) => <tr key={p.id}><td>{p.at}</td><td className="text-right tabular-nums">{rupees(p.amount)}</td><td className="text-right tabular-nums text-muted">{rupees(p.tds)}</td><td className="text-right tabular-nums font-semibold">{rupees(p.net)}</td><td><Badge tone={stateTone(p.status)}>{p.status}</Badge>{p.ref && <div className="text-[11px] text-muted mt-0.5">UTR {p.ref}</div>}</td></tr>)}</tbody></table></div>}</Card>
        <Card pad={false}><div className="p-5 pb-2"><h2 className="font-display text-lg font-bold">{t('wallet.activity', 'Activity')}</h2></div>
          <div className="divide-y divide-line">{transactions.data.map((x: any, i: number) => <div key={i} className="flex justify-between px-5 py-3 text-sm"><div><div className="capitalize">{x.reason.replace(/_/g, ' ')}</div><div className="text-xs text-muted">{x.at}</div></div><div className={`tabular-nums font-semibold ${x.type === 'credit' ? 'text-success' : ''}`}>{x.type === 'credit' ? '+' : '−'}{rupees(x.amount)}</div></div>)}</div>
          <div className="px-5 pb-4"><Pagination links={transactions.links} /></div></Card>
      </div>
      <aside className="space-y-4">
        <Card><div className="flex items-center justify-between mb-3"><h2 className="font-display text-lg font-bold">{t('earn.accounts', 'Payout accounts')}</h2><Button size="sm" variant="soft" icon="plus" onClick={() => setAddAcc(true)}>{t('common.add', 'Add')}</Button></div>
          {accounts.length === 0 ? <p className="text-sm text-muted">{t('earn.no_acc', 'Add a bank account or UPI ID to get paid.')}</p>
            : <ul className="space-y-2">{accounts.map((a: any) => <li key={a.id} className="flex items-center gap-3 rounded-md border border-line p-3"><I n={a.type === 'upi' ? 'mobile-screen' : 'building-columns'} className="text-muted" />
              <div className="flex-1 min-w-0 text-sm"><div className="font-medium truncate">{a.name}</div><div className="text-muted">{a.type === 'upi' ? 'UPI' : a.ifsc} ••••{a.last4}</div></div>
              {a.default && <Badge tone="brand">{t('earn.default', 'Default')}</Badge>}<button onClick={async () => (await confirm(t('earn.remove_acc', 'Remove this account?'), '', { danger: true })) && router.delete(`/creator/earnings/accounts/${a.id}`, { preserveScroll: true })} className="text-muted hover:text-danger" aria-label="Remove"><I n="trash" /></button></li>)}</ul>}</Card>
        {tds.length > 0 && <Card><h2 className="font-semibold mb-2">{t('earn.tds_summary', 'TDS summary')}</h2>{tds.map((x: any) => <div key={x.financial_year} className="flex justify-between text-sm py-1"><span>FY {x.financial_year}</span><span className="tabular-nums">{rupees(x.tds)} / {rupees(x.gross)}</span></div>)}</Card>}
        <Alert tone="info">{t('earn.cycle', 'Payouts are processed within 2 working days of your request.')}</Alert>
      </aside>
    </div>
    {withdraw && <WithdrawModal onClose={() => setWithdraw(false)} max={wallet.available} min={rules.min} tds={rules.tds} accounts={accounts} instant={addons.instant} onAdd={() => { setWithdraw(false); setAddAcc(true); }} />}
    {addAcc && <AccountModal onClose={() => setAddAcc(false)} />}
  </>;
}

function WithdrawModal({ onClose, max, min, tds, accounts, onAdd, instant }: any) {
  const t = useT();
  const f = useForm<any>({ amount: String(Math.floor(max / 100)), account_id: accounts.find((a: any) => a.default)?.id ?? accounts[0]?.id ?? '', instant: false });
  const net = Math.round(Number(f.data.amount || 0) * 100 * (1 - tds / 100));
  if (!accounts.length) return <Modal open onClose={onClose} title={t('earn.withdraw', 'Withdraw')}><p className="text-muted">{t('earn.no_acc', 'Add a bank account or UPI ID first.')}</p><Button className="mt-4" onClick={onAdd}>{t('earn.add_acc', 'Add account')}</Button></Modal>;
  return <Modal open onClose={onClose} title={t('earn.withdraw', 'Withdraw')} footer={<Button loading={f.processing} onClick={() => f.post('/creator/earnings/payout', { preserveScroll: true, onSuccess: onClose })}>{t('earn.request', 'Request :n', { n: rupees(net) })}</Button>}>
    <div className="space-y-4">
      <Field label={t('earn.amount', 'Amount')} error={f.errors.amount} help={t('earn.range', 'Between :a and :b', { a: rupees(min), b: rupees(max) })}><Input inputMode="numeric" prefix="₹" value={f.data.amount} onChange={(e: any) => f.setData('amount', e.target.value.replace(/\D/g, ''))} /></Field>
      <Field label={t('earn.to', 'To')}><Select value={f.data.account_id} onChange={(e: any) => f.setData('account_id', e.target.value)} options={accounts.map((a: any) => ({ value: a.id, label: `${a.name} ••••${a.last4}` }))} /></Field>
      {instant && <label className="flex items-start gap-3 rounded-md border border-line p-3 cursor-pointer"><input type="checkbox" className="mt-1 size-4 accent-[rgb(var(--brand))]" checked={f.data.instant} onChange={(e) => f.setData('instant', e.target.checked)} />
        <span><span className="font-medium"><I n="bolt" className="text-accent" /> {t('earn.instant', 'Instant payout')}</span><span className="block text-xs text-muted">{t('earn.instant_help', 'Jumps the queue. Fee :p% (min :m).', { p: instant.percent, m: rupees(instant.min) })}</span></span></label>}
      <div className="rounded-md bg-surface2 p-4 text-sm flex justify-between"><span className="text-muted">{t('earn.after_tds', 'After :p% TDS', { p: tds })}{f.data.instant && instant ? ` + ${t('earn.fee', 'fee')}` : ''}</span><b className="font-display text-lg">{rupees(f.data.instant && instant ? net - Math.max(instant.min, Math.round(Number(f.data.amount || 0) * instant.percent)) : net)}</b></div>
    </div>
  </Modal>;
}

function AccountModal({ onClose }: any) {
  const t = useT();
  const f = useForm({ type: 'upi', account_name: '', account_number: '', account_number_confirmation: '', ifsc: '', upi_id: '' });
  return <Modal open onClose={onClose} title={t('earn.add_acc', 'Add payout account')} footer={<Button loading={f.processing} onClick={() => f.post('/creator/earnings/accounts', { preserveScroll: true, onSuccess: onClose })}>{t('common.save', 'Save')}</Button>}>
    <div className="space-y-4">
      <Segmented value={f.data.type} onChange={(v) => f.setData('type', v)} options={[{ value: 'upi', label: 'UPI' }, { value: 'bank', label: t('earn.bank', 'Bank account') }]} />
      <Field label={t('earn.holder', 'Account holder name')} error={f.errors.account_name} help={t('earn.holder_help', 'Must match your PAN')}><Input value={f.data.account_name} onChange={(e: any) => f.setData('account_name', e.target.value)} /></Field>
      {f.data.type === 'upi' ? <Field label="UPI ID" error={f.errors.upi_id}><Input value={f.data.upi_id} onChange={(e: any) => f.setData('upi_id', e.target.value.trim())} placeholder="name@okhdfcbank" /></Field>
        : <><Field label={t('earn.acc_no', 'Account number')} error={f.errors.account_number}><Input inputMode="numeric" value={f.data.account_number} onChange={(e: any) => f.setData('account_number', e.target.value.replace(/\D/g, ''))} /></Field>
          <Field label={t('earn.acc_no2', 'Re-enter account number')}><Input inputMode="numeric" value={f.data.account_number_confirmation} onChange={(e: any) => f.setData('account_number_confirmation', e.target.value.replace(/\D/g, ''))} /></Field>
          <Field label="IFSC" error={f.errors.ifsc}><Input value={f.data.ifsc} onChange={(e: any) => f.setData('ifsc', e.target.value.toUpperCase())} /></Field></>}
      <p className="text-xs text-muted"><I n="lock" /> {t('earn.encrypted', 'Stored encrypted. Only the last 4 digits are ever shown.')}</p>
    </div>
  </Modal>;
}
