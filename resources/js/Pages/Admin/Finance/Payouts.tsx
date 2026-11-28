import { Link, router } from '@inertiajs/react';
import { Badge, Button, Empty, PageHeader, Pagination, Tabs, Title } from '@/Components/ui';
import { confirm } from '@/lib/swal';
import { rupees } from '@/lib/format';
import { r } from '@/lib/route';
import { useAdmin } from '@/Layouts/AdminShell';

export default function Payouts({ items, status, counts }: any) {
  const { can } = useAdmin();
  const act = async (p: any, action: string) => {
    const data: any = {};
    if (action === 'paid') { const ref = await confirm('Mark as paid', 'Enter the bank UTR / gateway reference', { input: 'text', placeholder: 'UTR' }); if (!ref) return; data.reference = ref; }
    else if (action === 'reject') { const note = await confirm('Reject payout', 'Money returns to the creator wallet.', { input: 'text', placeholder: 'Reason', danger: true }); if (!note) return; data.note = note; }
    else if (!(await confirm(`Approve ${rupees(p.net)} to ${p.creator?.name}?`))) return;
    router.post(r('admin.finance.payout', { payout: p.id, action }), data, { preserveScroll: true });
  };
  return <>
    <Title>Payouts</Title>
    <PageHeader back={r('admin.finance')} title="Payouts" />
    <Tabs value={status} tabs={['requested', 'approved', 'paid', 'rejected'].map((s) => ({ value: s, label: s, count: counts[s], href: r('admin.finance.payouts') + '?status=' + s }))} className="mb-4" />
    {items.data.length === 0 ? <Empty icon="money-bill-transfer" title="Nothing here" /> : <div className="card overflow-x-auto" style={{ padding: 0 }}><table className="table-k">
      <thead><tr><th>Creator</th><th>To</th><th className="text-right">Amount</th><th className="text-right">TDS</th><th className="text-right">Net</th><th>Requested</th><th /></tr></thead>
      <tbody>{items.data.map((p: any) => <tr key={p.id}><td><Link href={r('admin.creators.show', { influencer: p.creator?.public_id })} className="font-medium hover:text-brandink">{p.creator?.name}</Link></td>
        <td className="text-sm">{p.account ? <>{p.account.name}<div className="text-xs text-muted">{p.account.type === 'upi' ? 'UPI' : p.account.ifsc} ••••{p.account.last4}</div></> : '—'}</td>
        <td className="text-right tabular-nums">{rupees(p.amount)}</td><td className="text-right tabular-nums text-muted">{rupees(p.tds)}</td><td className="text-right tabular-nums font-semibold">{rupees(p.net)}</td><td className="text-muted">{p.requested}{p.ref && <div className="text-[11px]">UTR {p.ref}</div>}</td>
        <td className="text-right whitespace-nowrap">{can('finance.act') && status === 'requested' && <><Button size="sm" onClick={() => act(p, 'approve')}>Approve</Button><Button size="sm" variant="ghost" onClick={() => act(p, 'reject')}>Reject</Button></>}
          {can('finance.act') && status === 'approved' && <Button size="sm" onClick={() => act(p, 'paid')}>Mark paid</Button>}</td></tr>)}</tbody></table></div>}
    <Pagination links={items.links} />
  </>;
}
