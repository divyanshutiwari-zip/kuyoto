import { router, useForm } from '@inertiajs/react';
import { Button, Card, Field, I, Input, PageHeader, Segmented, Select, Stat, Title } from '@/Components/ui';
import { rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';
import { ToolNav } from './Index';

export default function Ledger({ items, totals, categories }: any) {
  const t = useT();
  const f = useForm({ kind: 'income', category: categories[0], amount: '', occurred_on: new Date().toISOString().slice(0, 10), note: '' });
  const inc = Number(totals?.income ?? 0), exp = Number(totals?.expense ?? 0);
  return <>
    <Title>{t('tool.ledger', 'Income & expenses')}</Title>
    <PageHeader title={t('tool.ledger', 'Income & expenses')} sub={t('tool.ledger_sub', 'This financial year')} />
    <ToolNav active="ledger" />
    <div className="grid grid-cols-3 gap-3 mb-6"><Stat label={t('tool.income', 'Income')} value={rupees(inc)} tone="success" icon="arrow-down" /><Stat label={t('tool.expense', 'Expenses')} value={rupees(exp)} icon="arrow-up" /><Stat label={t('tool.profit', 'Profit')} value={rupees(inc - exp)} icon="scale-balanced" /></div>
    <Card className="mb-6"><form onSubmit={(e) => { e.preventDefault(); f.post('/creator/tool/ledger', { preserveScroll: true, onSuccess: () => f.reset('amount', 'note') }); }} className="grid sm:grid-cols-[auto_1fr_120px_150px_1fr_auto] gap-3 items-end">
      <Segmented value={f.data.kind} onChange={(v) => f.setData('kind', v)} options={[{ value: 'income', label: t('tool.in', 'In') }, { value: 'expense', label: t('tool.out', 'Out') }]} />
      <Field label={t('tool.category', 'Category')}><Select value={f.data.category} onChange={(e: any) => f.setData('category', e.target.value)} options={categories} /></Field>
      <Field label={t('earn.amount', 'Amount')} error={f.errors.amount}><Input inputMode="numeric" prefix="₹" value={f.data.amount} onChange={(e: any) => f.setData('amount', e.target.value.replace(/[^\d.]/g, ''))} /></Field>
      <Field label={t('inv.date', 'Date')}><Input type="date" value={f.data.occurred_on} onChange={(e: any) => f.setData('occurred_on', e.target.value)} /></Field>
      <Field label={t('tool.note', 'Note')} optional><Input value={f.data.note} onChange={(e: any) => f.setData('note', e.target.value)} /></Field>
      <Button type="submit" loading={f.processing} disabled={!f.data.amount}>{t('common.add', 'Add')}</Button></form></Card>
    <div className="card overflow-x-auto" style={{ padding: 0 }}><table className="table-k"><thead><tr><th>{t('inv.date', 'Date')}</th><th>{t('tool.category', 'Category')}</th><th>{t('tool.note', 'Note')}</th><th className="text-right">{t('earn.amount', 'Amount')}</th><th /></tr></thead>
      <tbody>{items.map((x: any) => <tr key={x.id}><td>{x.occurred_on}</td><td>{x.category}</td><td className="text-muted">{x.note}</td><td className={`text-right tabular-nums font-semibold ${x.kind === 'income' ? 'text-success' : ''}`}>{x.kind === 'income' ? '+' : '−'}₹{Number(x.amount).toLocaleString('en-IN')}</td>
        <td className="text-right"><button onClick={() => router.delete(`/creator/tool/ledger/${x.id}`, { preserveScroll: true })} className="text-muted hover:text-danger" aria-label="Delete"><I n="trash" /></button></td></tr>)}</tbody></table></div>
  </>;
}
