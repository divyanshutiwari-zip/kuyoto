import { router } from '@inertiajs/react';
import { Badge, Button, Card, Empty, I, PageHeader, Pagination, Tabs, Title } from '@/Components/ui';
import { confirm } from '@/lib/swal';
import { compact, rupees, stateTone } from '@/lib/format';
import { r } from '@/lib/route';
import { useAdmin } from '@/Layouts/AdminShell';

export default function AdsIndex({ items, status, counts }: any) {
  const { can } = useAdmin();
  const act = async (a: any, action: string) => { const d: any = {}; if (action === 'reject') { const reason = await confirm('Reject ad', 'The advertiser is refunded and sees this reason.', { input: 'text', danger: true }); if (!reason) return; d.reason = reason; }
    router.post(r('admin.ads.act', { ad: a.id, action }), d, { preserveScroll: true }); };
  return <>
    <Title>Ads</Title>
    <PageHeader title="Ads" sub="Self-serve banner ads from brands and creators." actions={<><Button size="sm" variant="ghost" href={r('admin.r.index', { resource: 'ad-slot' })} icon="table-cells">Slots & pricing</Button><Button size="sm" variant="ghost" href={r('admin.sponsored')} icon="newspaper">Sponsored posts</Button></>} />
    <Tabs value={status} tabs={['in_review', 'approved', 'paused', 'pending_payment', 'rejected', 'all'].map((s) => ({ value: s, label: s.replace('_', ' '), count: counts[s], href: r('admin.ads') + '?status=' + s }))} className="mb-4" />
    {items.data.length === 0 ? <Empty icon="rectangle-ad" title="No ads here" /> : <div className="grid gap-4 lg:grid-cols-2">{items.data.map((a: any) => <Card key={a.id} pad={false} className="overflow-hidden">
      <div className="grid grid-cols-[2fr_1fr] bg-surface2"><div className="aspect-[3/1]">{a.image && <img src={a.image} alt="" className="size-full object-cover" />}</div><div className="aspect-[3/2] sm:aspect-auto">{a.mobile && <img src={a.mobile} alt="" className="size-full object-cover" />}</div></div>
      <div className="p-4"><div className="flex justify-between gap-2"><div className="font-semibold">{a.title}</div><Badge tone={stateTone(a.status)}>{a.status.replace('_', ' ')}</Badge></div>
        <div className="text-sm text-muted mt-1">{a.advertiser.name} ({a.advertiser.type === 'influencer' ? 'creator' : 'brand'}) · {a.slot} · {a.from} → {a.to}</div>
        <a href={a.url} target="_blank" rel="noopener nofollow" className="text-sm text-brandink break-all"><I n="link" /> {a.url}</a>
        <div className="flex gap-4 text-sm mt-2"><span>{rupees(a.budget)} budget</span><span>{compact(a.impressions)} views</span><span>{a.clicks} clicks · {a.ctr}%</span></div>
        {a.targeting && Object.keys(a.targeting).length > 0 && <div className="text-xs text-muted mt-1">Targeting: {JSON.stringify(a.targeting)}</div>}
        {can('ads.approve') && <div className="flex gap-2 mt-3">
          {a.status === 'in_review' && <><Button size="sm" icon="check" onClick={() => act(a, 'approve')}>Approve</Button><Button size="sm" variant="ghost" onClick={() => act(a, 'reject')}>Reject</Button></>}
          {a.status === 'approved' && <Button size="sm" variant="soft" onClick={() => act(a, 'pause')}>Pause</Button>}{a.status === 'paused' && <Button size="sm" variant="soft" onClick={() => act(a, 'resume')}>Resume</Button>}</div>}
      </div></Card>)}</div>}
    <Pagination links={items.links} />
  </>;
}
