import { Link, router } from '@inertiajs/react';
import { Badge, Button, Card, Empty, I, PageHeader, Pagination, Tabs, Title } from '@/Components/ui';
import { confirm } from '@/lib/swal';
import { r } from '@/lib/route';
import { useAdmin } from '@/Layouts/AdminShell';

export default function Verifications({ items, status, type, counts }: any) {
  const { can } = useAdmin();
  const go = (p: any) => router.get(r('admin.verifications'), { status, type, ...p }, { preserveState: true });
  const decide = async (v: any, decision: string) => {
    let note: any = '';
    if (decision === 'rejected') { note = await confirm('Reject — tell them why', '', { input: 'text', placeholder: 'e.g. Screenshot is blurry, upload again', danger: true }); if (!note) return; }
    router.post(r('admin.verifications.decide', { verification: v.id }), { decision, note }, { preserveScroll: true });
  };
  return <>
    <Title>Verifications</Title>
    <PageHeader title="Verification queue" sub="Documents open from private storage and every view is logged." />
    <Tabs value={status} onChange={(v) => go({ status: v })} tabs={['pending', 'approved', 'rejected'].map((s) => ({ value: s, label: s, count: s === 'pending' ? Object.values(counts).reduce((a: number, b: any) => a + Number(b), 0) as number : undefined }))} className="mb-3" />
    <div className="flex flex-wrap gap-2 mb-4"><button onClick={() => go({ type: '' })} className={`chip ${!type ? 'chip-on' : ''}`}>All</button>{Object.entries(counts).map(([t, n]: any) => <button key={t} onClick={() => go({ type: t })} className={`chip capitalize ${type === t ? 'chip-on' : ''}`}>{t} <span className="badge badge-muted">{n}</span></button>)}</div>
    {items.data.length === 0 ? <Empty icon="id-card" title="Queue is clear" /> : <div className="grid gap-3 lg:grid-cols-2">{items.data.map((v: any) => <Card key={v.id}>
      <div className="flex justify-between gap-3"><div><Badge tone="info" className="capitalize">{v.type}</Badge> <span className="text-xs text-muted ml-1">{v.at}</span>
        {v.who && <div className="mt-2"><Link href={v.who.url} className="font-semibold hover:text-brandink">{v.who.name}</Link> <span className="text-xs text-muted">{v.who.kind === 'influencer' ? 'creator' : 'brand'}</span></div>}</div>
        {v.has_document && <Button size="sm" variant="soft" icon="file-shield" href={r('admin.verifications.document', { verification: v.id })} external>View document</Button>}</div>
      <dl className="mt-3 grid grid-cols-2 gap-x-4 gap-y-1 text-sm">{Object.entries(v.data || {}).map(([k, val]: any) => <div key={k}><dt className="text-muted text-xs capitalize">{k}</dt><dd className="font-mono text-[13px] break-all">{String(val)}</dd></div>)}</dl>
      {v.note && <p className="text-sm text-muted mt-2">{v.note}</p>}
      {status === 'pending' && can('verification.decide') && <div className="flex gap-2 mt-4"><Button size="sm" icon="check" onClick={() => decide(v, 'approved')}>Approve</Button><Button size="sm" variant="ghost" icon="xmark" onClick={() => decide(v, 'rejected')}>Reject</Button></div>}
    </Card>)}</div>}
    <Pagination links={items.links} />
  </>;
}
