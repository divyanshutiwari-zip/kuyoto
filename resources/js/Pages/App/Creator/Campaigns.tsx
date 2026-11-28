import { Link, router } from '@inertiajs/react';
import { Badge, Card, Empty, I, PageHeader, Pagination, Segmented, Title } from '@/Components/ui';
import { deliverableLabel, rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

export const CampaignCard = ({ c }: any) => <Link href={`/creator/campaigns/${c.id}`}><Card className="hover:border-linestrong h-full">
  <div className="flex items-center gap-3"><img src={c.logo || '/images/avatar-placeholder.svg'} alt="" className="size-10 rounded-full object-cover" /><div className="min-w-0 flex-1"><div className="font-semibold truncate">{c.title}</div><div className="text-xs text-muted">{c.brand} · {c.at}</div></div>{c.my && <Badge tone="info">{c.my}</Badge>}</div>
  <div className="mt-3 flex flex-wrap gap-1.5">{(c.deliverables || []).slice(0, 3).map((d: any, i: number) => <span key={i} className="chip h-7 text-xs">{d.qty} × {deliverableLabel(d.type)}</span>)}</div>
  <div className="mt-3 flex justify-between text-sm"><span className="text-muted">{c.city && <><I n="location-dot" /> {c.city}</>}{c.category && ` · ${c.category}`}</span>{c.budget[1] > 0 && <b>{rupees(c.budget[0])}–{rupees(c.budget[1])}</b>}</div>
</Card></Link>;

export default function CreatorCampaigns({ open, invites, enabled, nearby }: any) {
  const t = useT();
  return <>
    <Title>{t('nav.campaigns', 'Campaigns')}</Title>
    <PageHeader title={t('nav.campaigns', 'Campaigns')} sub={t('cc.sub', 'Brands post briefs here. Apply with a short pitch and your price.')} />
    {invites.length > 0 && <section className="mb-10"><h2 className="font-display text-lg font-bold mb-3">{t('cc.yours', 'Invites & applications')}</h2><div className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">{invites.map((c: any) => <CampaignCard key={c.id} c={c} />)}</div></section>}
    {enabled && <section><div className="flex items-center justify-between mb-3"><h2 className="font-display text-lg font-bold">{t('cc.open', 'Open campaigns')}</h2>
      <Segmented value={nearby ? '1' : '0'} onChange={(v) => router.get('/creator/campaigns', { nearby: v }, { preserveState: true })} options={[{ value: '1', label: t('cc.near', 'Near me') }, { value: '0', label: t('cc.all', 'All India') }]} /></div>
      {!open || open.data.length === 0 ? <Empty icon="bullhorn" title={t('cc.none', 'No open campaigns right now')} text={t('cc.none_text', 'New briefs appear every week. Turn on WhatsApp alerts in Settings.')} />
        : <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">{open.data.map((c: any) => <CampaignCard key={c.id} c={c} />)}</div>}
      {open && <Pagination links={open.links} />}</section>}
  </>;
}
