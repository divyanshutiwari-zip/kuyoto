import { router } from '@inertiajs/react';
import { Button, PageHeader, Pagination, Title } from '@/Components/ui';
import { confirm } from '@/lib/swal';
import { r } from '@/lib/route';

const short = (v: any) => { const s = typeof v === 'string' ? v : JSON.stringify(v); return s && s.length > 80 ? s.slice(0, 80) + '…' : s; };

export default function History({ items }: any) {
  return <>
    <Title>Settings history</Title>
    <PageHeader back={r('admin.settings')} title="Settings history" sub="Every change, who made it, and one-click rollback." />
    <div className="card overflow-x-auto" style={{ padding: 0 }}><table className="table-k"><thead><tr><th>When</th><th>Setting</th><th>From</th><th>To</th><th>By</th><th /></tr></thead>
      <tbody>{items.data.map((h: any) => <tr key={h.id}><td className="whitespace-nowrap text-muted">{h.at}</td><td><div className="font-medium">{h.label}</div><code className="text-[11px] text-muted">{h.key}</code></td>
        <td className="font-mono text-xs text-danger/80">{short(h.old)}</td><td className="font-mono text-xs text-success">{short(h.new)}</td><td>{h.admin ?? 'system'}</td>
        <td><Button size="sm" variant="soft" icon="rotate-left" onClick={async () => (await confirm('Roll back?', `Restore ${h.key} to its previous value.`)) && router.post(r('admin.settings.rollback', { history: h.id }), {}, { preserveScroll: true })}>Rollback</Button></td></tr>)}</tbody></table></div>
    <Pagination links={items.links} />
  </>;
}
