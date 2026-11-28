import { Link, router } from '@inertiajs/react';
import { Avatar, Badge, Button, Card, Empty, PageHeader, Select, Stat, Title } from '@/Components/ui';
import { compact, rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function Reports({ totals, rows, campaign, client, campaigns, clients }: any) {
  const t = useT();
  const go = (p: any) => router.get('/app/reports', Object.fromEntries(Object.entries({ campaign: campaign?.id, client: client?.id, ...p }).filter(([, v]) => v)) as any, { preserveScroll: true });
  const qs = new URLSearchParams(Object.fromEntries(Object.entries({ campaign: campaign?.id, client: client?.id, format: 'pdf' }).filter(([, v]) => v)) as any).toString();
  return <>
    <Title>{t('nav.reports', 'Results')}</Title>
    <PageHeader title={t('nav.reports', 'Results')} sub={t('report.sub', 'What your collabs delivered. Creators add these numbers from their insights after posting.')}
      actions={rows.length > 0 && <a href={`/app/reports?${qs}`} className="btn btn-soft"><i className="fa-solid fa-file-pdf" /> PDF</a>} />
    <div className="flex flex-wrap gap-3 mb-5">
      {campaigns.length > 0 && <Select className="w-auto min-w-48" value={campaign?.id ?? ''} onChange={(e: any) => go({ campaign: e.target.value })} placeholder={t('report.all_campaigns', 'All collabs')} options={campaigns} />}
      {clients.length > 0 && <Select className="w-auto min-w-40" value={client?.id ?? ''} onChange={(e: any) => go({ client: e.target.value })} placeholder={t('report.all_clients', 'All clients')} options={clients} />}
    </div>
    {rows.length === 0 ? <Empty icon="chart-column" title={t('report.none', 'No delivered collabs yet')} text={t('report.none_text', 'Results appear here after a creator delivers.')} /> : <>
      <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
        <Stat label={t('report.spent', 'Spent')} value={rupees(totals.spend)} icon="indian-rupee-sign" /><Stat label={t('report.views', 'Views')} value={compact(totals.views)} icon="eye" />
        <Stat label={t('report.eng', 'Likes + comments + shares')} value={compact(totals.likes + totals.comments + totals.shares + totals.saves)} icon="heart" />
        <Stat label={t('report.cpv', 'Cost per view')} value={totals.cpv != null ? `₹${totals.cpv}` : '—'} icon="scale-balanced" hint={`${totals.reported}/${totals.bookings} ${t('report.reported_s', 'reported')}`} />
      </div>
      <Card pad={false}><div className="overflow-x-auto"><table className="table-k"><thead><tr><th>{t('report.creator', 'Creator')}</th><th className="text-right">{t('report.spent', 'Spent')}</th><th className="text-right">{t('report.views', 'Views')}</th><th className="text-right">{t('report.likes', 'Likes')}</th><th className="text-right">{t('report.comments', 'Comments')}</th><th className="text-right">{t('report.shares', 'Shares')}</th></tr></thead>
        <tbody>{rows.map((r: any) => <tr key={r.id}><td><Link href={`/app/bookings/${r.id}`} className="flex items-center gap-3 min-w-[180px]"><Avatar src={r.creator.avatar} name={r.creator.name} size={36} /><span className="min-w-0"><span className="block font-medium truncate">{r.creator.name}</span><span className="block text-xs text-muted truncate">{r.title} · {r.date}</span></span></Link></td>
          <td className="text-right tabular-nums">{r.barter ? <Badge tone="accent">Barter</Badge> : rupees(r.spend)}</td>
          {r.metrics ? ['views', 'likes', 'comments', 'shares'].map((k) => <td key={k} className="text-right tabular-nums">{r.metrics[k] != null ? compact(r.metrics[k]) : '—'}</td>) : <td colSpan={4} className="text-right text-xs text-muted">{t('report.waiting', 'Waiting for creator')}</td>}</tr>)}</tbody></table></div></Card>
    </>}
  </>;
}
