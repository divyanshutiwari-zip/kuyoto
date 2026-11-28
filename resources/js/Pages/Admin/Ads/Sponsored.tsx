import { router } from '@inertiajs/react';
import { Badge, Button, Card, Empty, PageHeader, Pagination, Tabs, Title } from '@/Components/ui';
import { confirm } from '@/lib/swal';
import { stateTone } from '@/lib/format';
import { r } from '@/lib/route';

export default function Sponsored({ items, status }: any) {
  const act = async (o: any, action: string) => { const d: any = {}; if (action === 'reject') { const note = await confirm('Reject order', '', { input: 'text', danger: true }); if (!note) return; d.note = note; } router.post(r('admin.sponsored.act', { order: o.id, action }), d, { preserveScroll: true }); };
  return <>
    <Title>Sponsored posts</Title>
    <PageHeader back={r('admin.ads')} title="Sponsored posts" actions={<Button size="sm" variant="ghost" href={r('admin.r.index', { resource: 'sponsored-package' })}>Packages</Button>} />
    <Tabs value={status} tabs={['in_review', 'approved', 'published', 'rejected', 'all'].map((s) => ({ value: s, label: s.replace('_', ' '), href: r('admin.sponsored') + '?status=' + s }))} className="mb-4" />
    {items.data.length === 0 ? <Empty icon="newspaper" title="No orders" /> : <div className="space-y-3">{items.data.map((o: any) => <Card key={o.id}>
      <div className="flex justify-between gap-3"><div><div className="font-semibold">{o.title}</div><div className="text-sm text-muted">{o.buyer} · {o.package} · rel="{o.rel}" · {o.at}</div></div><Badge tone={stateTone(o.status)}>{o.status}</Badge></div>
      <details className="mt-3"><summary className="cursor-pointer text-sm text-brandink">Read article</summary><div className="prose-k text-sm mt-3" dangerouslySetInnerHTML={{ __html: o.body }} /></details>
      <div className="flex gap-2 mt-3">{o.status === 'in_review' && <><Button size="sm" onClick={() => act(o, 'approve')}>Approve</Button><Button size="sm" variant="ghost" onClick={() => act(o, 'reject')}>Reject</Button></>}
        {o.status === 'approved' && <Button size="sm" onClick={() => act(o, 'publish')}>Create blog draft</Button>}{o.post && <Button size="sm" variant="soft" href={o.post}>Open post</Button>}</div>
    </Card>)}</div>}
    <Pagination links={items.links} />
  </>;
}
