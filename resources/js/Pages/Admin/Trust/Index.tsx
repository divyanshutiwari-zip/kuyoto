import { Link, router } from '@inertiajs/react';
import { Badge, Button, Card, Empty, I, PageHeader, Tabs, Title } from '@/Components/ui';
import { confirm } from '@/lib/swal';
import { r } from '@/lib/route';
import { useAdmin } from '@/Layouts/AdminShell';

export default function TrustIndex({ tab, appeals, strikes, reports, counts }: any) {
  const { can } = useAdmin();
  const decide = async (a: any, decision: string) => { const note = await confirm(decision === 'accepted' ? 'Accept appeal & lift the strike?' : 'Reject appeal?', '', { input: 'text', placeholder: 'Note to the creator (optional)', danger: decision === 'rejected' }); if (note === false) return;
    router.post(r('admin.trust.appeal', { appeal: a.id }), { decision, note }, { preserveScroll: true }); };
  return <>
    <Title>Trust & safety</Title>
    <PageHeader title="Trust & safety" sub="Contact-bypass strikes, appeals and user reports." actions={<><Button size="sm" variant="ghost" href={r('admin.trust.messages')} icon="comment-slash">Flagged messages</Button><Button size="sm" variant="ghost" href={r('admin.r.index', { resource: 'blacklist' })} icon="ban">Blocklist</Button></>} />
    <Tabs value={tab} tabs={[{ value: 'appeals', label: 'Appeals', count: counts.appeals, href: r('admin.trust') + '?tab=appeals' }, { value: 'reports', label: 'Reports', count: counts.reports, href: r('admin.trust') + '?tab=reports' }, { value: 'strikes', label: 'Strikes', count: counts.strikes, href: r('admin.trust') + '?tab=strikes' }]} className="mb-5" />
    {tab === 'appeals' && (appeals.length === 0 ? <Empty icon="scale-balanced" title="No open appeals" /> : <div className="space-y-3">{appeals.map((a: any) => <Card key={a.id}>
      <div className="flex flex-wrap justify-between gap-2"><Link href={r('admin.creators.show', { influencer: a.creator?.public_id })} className="font-semibold hover:text-brandink">{a.creator?.name} <span className="text-muted font-normal">@{a.creator?.username}</span></Link><span className="text-xs text-muted">{a.at}</span></div>
      {a.strike && <div className="mt-2 rounded-sm bg-surface2 p-3 text-sm"><b>Strike:</b> {a.strike.reason} <span className="text-muted">({a.strike.source}, {a.strike.action})</span>
        {a.strike.findings && <pre className="mt-2 text-xs text-muted whitespace-pre-wrap">{JSON.stringify(a.strike.findings, null, 1)}</pre>}</div>}
      <p className="mt-3 whitespace-pre-line">{a.message}</p>
      {can('trust.act') && <div className="flex gap-2 mt-4"><Button size="sm" icon="check" onClick={() => decide(a, 'accepted')}>Accept & lift</Button><Button size="sm" variant="ghost" onClick={() => decide(a, 'rejected')}>Reject</Button></div>}
    </Card>)}</div>)}
    {tab === 'reports' && (reports.length === 0 ? <Empty icon="flag" title="No open reports" /> : <div className="space-y-3">{reports.map((x: any) => <Card key={x.id} className="flex flex-wrap justify-between gap-3">
      <div><Badge tone="danger">{x.reason}</Badge> <span className="text-sm ml-1">{x.type}: <b>{x.target}</b></span><p className="text-sm text-muted mt-1">{x.details}</p><div className="text-xs text-muted mt-1">by {x.by} · {x.at}</div></div>
      {can('trust.act') && <div className="flex gap-2 items-start"><Button size="sm" onClick={() => router.post(r('admin.trust.report', { report: x.id }), { decision: 'resolved' }, { preserveScroll: true })}>Resolved</Button><Button size="sm" variant="ghost" onClick={() => router.post(r('admin.trust.report', { report: x.id }), { decision: 'dismissed' }, { preserveScroll: true })}>Dismiss</Button></div>}
    </Card>)}</div>)}
    {tab === 'strikes' && <Card pad={false} className="overflow-x-auto"><table className="table-k"><thead><tr><th>Creator</th><th>Reason</th><th>Source</th><th>Action</th><th>When</th><th /></tr></thead>
      <tbody>{strikes.map((s: any) => <tr key={s.id}><td><Link href={r('admin.creators.show', { influencer: s.creator?.public_id })} className="hover:text-brandink">{s.creator?.name}</Link></td><td>{s.reason}</td><td>{s.source}</td><td><Badge tone={s.active ? 'danger' : 'muted'}>{s.action}</Badge></td><td className="text-muted">{s.at}</td>
        <td>{s.active && can('trust.act') && <Button size="sm" variant="soft" onClick={() => router.post(r('admin.trust.lift', { strike: s.id }), {}, { preserveScroll: true })}>Lift</Button>}</td></tr>)}</tbody></table></Card>}
  </>;
}
