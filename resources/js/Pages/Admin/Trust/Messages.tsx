import { Badge, Card, Empty, PageHeader, Pagination, Title } from '@/Components/ui';
import { r } from '@/lib/route';

export default function Messages({ items }: any) {
  return <>
    <Title>Flagged messages</Title>
    <PageHeader back={r('admin.trust')} title="Flagged chat messages" sub="Messages where the scanner masked contact details." />
    {items.data.length === 0 ? <Empty icon="comment-slash" title="Nothing flagged" /> : <div className="space-y-2">{items.data.map((m: any) => <Card key={m.id} className="p-4"><div className="flex justify-between text-xs text-muted"><span>{m.sender} · conversation {m.conversation}</span><span>{m.at}</span></div>
      <p className="mt-1.5">{m.body}</p>{m.reason && <Badge tone="danger" className="mt-2">{m.reason}</Badge>}</Card>)}</div>}
    <Pagination links={items.links} />
  </>;
}
