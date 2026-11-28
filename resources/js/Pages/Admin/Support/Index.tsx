import { router } from '@inertiajs/react';
import { Badge, Button, Empty, PageHeader, Pagination, Tabs, Title } from '@/Components/ui';
import { stateTone } from '@/lib/format';
import { r } from '@/lib/route';

export default function SupportIndex({ items, status, filters }: any) {
  return <>
    <Title>Support</Title>
    <PageHeader title="Support tickets" actions={<><Button size="sm" variant={filters.mine ? 'primary' : 'ghost'} onClick={() => router.get(r('admin.support'), { status, mine: filters.mine ? '' : 1 })}>Assigned to me</Button><Button size="sm" variant="ghost" href={r('admin.r.index', { resource: 'help-article' })}>Help centre</Button></>} />
    <Tabs value={status} tabs={['open', 'awaiting_user', 'resolved', 'closed', 'all'].map((s) => ({ value: s, label: s.replace('_', ' '), href: r('admin.support') + '?status=' + s }))} className="mb-4" />
    {items.data.length === 0 ? <Empty icon="headset" title="Inbox zero" /> : <div className="card overflow-x-auto" style={{ padding: 0 }}><table className="table-k"><thead><tr><th>Subject</th><th>From</th><th>Category</th><th>Priority</th><th>Status</th><th>Assigned</th><th>Last reply</th></tr></thead>
      <tbody>{items.data.map((t: any) => <tr key={t.id} className="cursor-pointer" onClick={() => router.visit(r('admin.support.show', { ticket: t.id }))}><td className="font-medium">{t.subject}</td><td>{t.requester.name}<div className="text-xs text-muted">{t.requester.type === 'influencer' ? 'creator' : 'brand'}</div></td>
        <td className="capitalize">{t.category}</td><td><Badge tone={t.priority === 'urgent' ? 'danger' : t.priority === 'high' ? 'pop' : 'muted'}>{t.priority}</Badge></td><td><Badge tone={stateTone(t.status)}>{t.status.replace('_', ' ')}</Badge></td><td>{t.assigned ?? '—'}</td><td className="text-muted">{t.at}</td></tr>)}</tbody></table></div>}
    <Pagination links={items.links} />
  </>;
}
