import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Button, Card, Empty, Field, I, Input, Modal, PageHeader, Select, Textarea, Title } from '@/Components/ui';
import { rupees, stateTone } from '@/lib/format';
import { confirm } from '@/lib/swal';
import { useT } from '@/lib/i18n';
import { ToolNav } from './Index';

export default function ToolInvoices({ items, seller }: any) {
  const t = useT();
  const [edit, setEdit] = useState<any>(null);
  return <>
    <Title>{t('tool.invoices', 'Invoices')}</Title>
    <PageHeader title={t('tool.invoices', 'Invoices')} sub={t('tool.inv_sub', 'Send a clean (GST-ready) invoice to any client in 30 seconds.')} actions={<Button icon="plus" onClick={() => setEdit({ client_name: '', client_gstin: '', client_address: '', items: [{ label: '', qty: 1, rate: '' }], tax_percent: seller.gstin ? 18 : 0, status: 'draft', due_date: '' })}>{t('tool.new_inv', 'New invoice')}</Button>} />
    <ToolNav active="invoices" />
    {items.length === 0 ? <Empty icon="file-invoice" title={t('tool.no_inv', 'No invoices yet')} />
      : <div className="card overflow-x-auto" style={{ padding: 0 }}><table className="table-k"><thead><tr><th>#</th><th>{t('tool.client', 'Client')}</th><th>{t('inv.date', 'Date')}</th><th className="text-right">{t('inv.total', 'Total')}</th><th>{t('verify.status', 'Status')}</th><th /></tr></thead>
        <tbody>{items.map((i: any) => <tr key={i.id}><td className="font-mono text-xs">{i.number}</td><td>{i.client_name}</td><td>{i.created_at?.slice(0, 10)}</td><td className="text-right tabular-nums font-semibold">{rupees(i.total)}</td><td><Badge tone={stateTone(i.status === 'sent' ? 'pending' : i.status === 'paid' ? 'completed' : 'draft')}>{i.status}</Badge></td>
          <td className="text-right whitespace-nowrap"><Button size="sm" variant="ghost" onClick={() => setEdit(i)}>{t('common.edit', 'Edit')}</Button><Button size="sm" variant="soft" icon="download" href={`/creator/tool/invoices/${i.id}/pdf`} external>PDF</Button></td></tr>)}</tbody></table></div>}
    {edit && <InvoiceModal inv={edit} onClose={() => setEdit(null)} />}
  </>;
}

function InvoiceModal({ inv, onClose }: any) {
  const t = useT();
  const f = useForm<any>({ ...inv, due_date: inv.due_date?.slice?.(0, 10) ?? '' });
  const setItem = (i: number, k: string, v: any) => f.setData('items', f.data.items.map((x: any, j: number) => j === i ? { ...x, [k]: v } : x));
  const sub = f.data.items.reduce((s: number, x: any) => s + Number(x.qty || 0) * Number(x.rate || 0), 0);
  const tax = sub * Number(f.data.tax_percent || 0) / 100;
  const save = () => inv.id ? f.put(`/creator/tool/invoices/${inv.id}`, { preserveScroll: true, onSuccess: onClose }) : f.post('/creator/tool/invoices', { preserveScroll: true, onSuccess: onClose });
  return <Modal open onClose={onClose} size="xl" title={inv.number || t('tool.new_inv', 'New invoice')} footer={<>{inv.id && <Button variant="ghost" className="mr-auto text-danger" onClick={async () => (await confirm(t('common.delete_q', 'Delete?'), '', { danger: true })) && router.delete(`/creator/tool/invoices/${inv.id}`, { preserveScroll: true, onSuccess: onClose })}>{t('common.delete', 'Delete')}</Button>}<Button loading={f.processing} onClick={save}>{t('common.save', 'Save')}</Button></>}>
    <div className="grid gap-4 sm:grid-cols-2">
      <Field label={t('tool.client', 'Client')} error={f.errors.client_name}><Input value={f.data.client_name} onChange={(e: any) => f.setData('client_name', e.target.value)} /></Field>
      <Field label={t('tool.client_gst', 'Client GSTIN')} optional error={f.errors.client_gstin}><Input value={f.data.client_gstin ?? ''} onChange={(e: any) => f.setData('client_gstin', e.target.value.toUpperCase())} /></Field>
      <Field label={t('tool.address', 'Billing address')} optional className="sm:col-span-2"><Textarea rows={2} value={f.data.client_address ?? ''} onChange={(e: any) => f.setData('client_address', e.target.value)} /></Field>
    </div>
    <div className="mt-5 space-y-2">{f.data.items.map((x: any, i: number) => <div key={i} className="grid grid-cols-[1fr_70px_110px_36px] gap-2">
      <Input placeholder={t('tool.item', 'Item')} value={x.label} onChange={(e: any) => setItem(i, 'label', e.target.value)} /><Input type="number" min={1} value={x.qty} onChange={(e: any) => setItem(i, 'qty', e.target.value)} />
      <Input inputMode="numeric" prefix="₹" value={x.rate} onChange={(e: any) => setItem(i, 'rate', e.target.value.replace(/[^\d.]/g, ''))} />
      <button type="button" className="btn-icon" onClick={() => f.setData('items', f.data.items.filter((_: any, j: number) => j !== i))} aria-label="Remove"><I n="xmark" /></button></div>)}
      <Button size="sm" variant="ghost" icon="plus" onClick={() => f.setData('items', [...f.data.items, { label: '', qty: 1, rate: '' }])}>{t('tool.add_line', 'Add line')}</Button></div>
    <div className="mt-5 grid sm:grid-cols-3 gap-4 items-end">
      <Field label="GST %"><Select value={String(f.data.tax_percent)} onChange={(e: any) => f.setData('tax_percent', Number(e.target.value))} options={['0', '5', '12', '18', '28']} /></Field>
      <Field label={t('verify.status', 'Status')}><Select value={f.data.status} onChange={(e: any) => f.setData('status', e.target.value)} options={['draft', 'sent', 'paid', 'overdue', 'cancelled']} /></Field>
      <Field label={t('tool.due', 'Due date')}><Input type="date" value={f.data.due_date} onChange={(e: any) => f.setData('due_date', e.target.value)} /></Field>
    </div>
    <div className="mt-5 rounded-md bg-surface2 p-4 text-sm space-y-1"><div className="flex justify-between"><span>{t('tool.subtotal', 'Subtotal')}</span><span>₹{sub.toLocaleString('en-IN')}</span></div><div className="flex justify-between"><span>GST</span><span>₹{tax.toLocaleString('en-IN')}</span></div>
      <div className="flex justify-between font-semibold text-base pt-1 border-t border-line"><span>{t('inv.total', 'Total')}</span><span>₹{(sub + tax).toLocaleString('en-IN')}</span></div></div>
  </Modal>;
}
