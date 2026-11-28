import { router } from '@inertiajs/react';
import { PageHeader, Pagination, Select, Title } from '@/Components/ui';
import { rupees } from '@/lib/format';
import { r } from '@/lib/route';

export default function Ledger({ items, accounts, filters }: any) {
  return <>
    <Title>Ledger</Title>
    <PageHeader back={r('admin.finance')} title="Ledger" sub="Immutable double-entry journal." actions={<Select value={filters.account ?? ''} onChange={(e: any) => router.get(r('admin.finance.ledger'), { account: e.target.value })} placeholder="All accounts" options={accounts} className="h-9 w-auto" />} />
    <div className="card overflow-x-auto" style={{ padding: 0 }}><table className="table-k"><thead><tr><th>When</th><th>Txn</th><th>Account</th><th className="text-right">Debit</th><th className="text-right">Credit</th><th>Ref</th><th>Memo</th></tr></thead>
      <tbody>{items.data.map((e: any) => <tr key={e.id}><td className="whitespace-nowrap text-muted">{e.at}</td><td><button onClick={() => router.get(r('admin.finance.ledger'), { txn: e.txn_id })} className="font-mono text-[11px] text-brandink">{String(e.txn_id).slice(0, 10)}</button></td>
        <td className="font-mono text-xs">{e.account}</td><td className="text-right tabular-nums">{e.debit ? rupees(e.debit) : ''}</td><td className="text-right tabular-nums">{e.credit ? rupees(e.credit) : ''}</td><td className="text-xs text-muted">{e.reference_type} {e.reference_id}</td><td className="text-sm">{e.memo}</td></tr>)}</tbody></table></div>
    <Pagination links={items.links} />
  </>;
}
