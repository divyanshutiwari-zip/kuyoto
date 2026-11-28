import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import CreatorCard from '@/Components/CreatorCard';
import { StateBadge } from '@/Components/booking';
import { Badge, Button, Card, Empty, I, PageHeader, Tabs, Title } from '@/Components/ui';
import { deliverableLabel, rupees } from '@/lib/format';
import { confirm } from '@/lib/swal';
import { useT } from '@/lib/i18n';

export default function CampaignShow({ campaign: c, applications, bookings }: any) {
  const t = useT();
  const [tab, setTab] = useState('applicants');
  const status = (s: string) => router.post(`/app/campaigns/${c.id}/status`, { status: s }, { preserveScroll: true });
  const act = async (a: any, action: string) => { if (action === 'hire' && !(await confirm(t('camp.hire_q', 'Send a booking request to :n?', { n: a.creator.name }), a.quote ? t('camp.at', 'At :p', { p: rupees(a.quote) }) : ''))) return;
    router.post(`/app/campaigns/${c.id}/applications/${a.id}`, { action }, { preserveScroll: true }); };
  return <>
    <Title>{c.title}</Title>
    <PageHeader back="/app/campaigns" title={c.title} sub={<span className="flex items-center gap-2"><StateBadge s={c.status} />{c.city && <span className="text-sm"><I n="location-dot" /> {c.city}</span>}</span>}
      actions={<><Button href={`/app/campaigns/${c.id}/edit`} variant="ghost" icon="pen">{t('common.edit', 'Edit')}</Button>
        {c.status !== 'live' ? <Button icon="play" onClick={() => status('live')}>{c.type === 'open' ? t('camp.publish', 'Publish') : t('camp.activate', 'Activate')}</Button> : <Button variant="outline" icon="pause" onClick={() => status('paused')}>{t('camp.pause', 'Pause')}</Button>}
        {c.status !== 'closed' && <Button variant="soft" onClick={() => status('closed')}>{t('camp.close', 'Close')}</Button>}
        <Button variant="outline" icon="user-plus" href={`/app/discover`}>{t('camp.invite_more', 'Invite creators')}</Button></>} />
    <div className="grid gap-6 lg:grid-cols-[1fr_340px]">
      <div className="min-w-0">
        <Tabs value={tab} onChange={setTab} tabs={[{ value: 'applicants', label: t('camp.applicants', 'Creators'), count: applications.length }, { value: 'bookings', label: t('nav.bookings', 'Bookings'), count: bookings.length }]} className="mb-5" />
        {tab === 'applicants' && (applications.length === 0 ? <Empty icon="users" title={t('camp.no_apps', 'No creators yet')} text={c.type === 'open' ? t('camp.no_apps_open', 'Publish to let creators apply.') : t('camp.no_apps_invite', 'Open a creator profile and invite them from Discover.')} />
          : <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">{applications.map((a: any) => <div key={a.id} className="space-y-2">
            {a.creator && <CreatorCard c={a.creator} />}
            <Card className="p-4"><div className="flex justify-between items-center"><Badge tone={a.status === 'hired' ? 'brand' : a.status === 'rejected' ? 'muted' : 'info'}>{a.status}</Badge>{a.quote && <b className="font-display">{rupees(a.quote)}</b>}</div>
              {a.pitch && <p className="text-sm mt-2 line-clamp-4">{a.pitch}</p>}
              {!['hired', 'rejected'].includes(a.status) && <div className="flex gap-2 mt-3"><Button size="sm" onClick={() => act(a, 'hire')}>{t('camp.hire', 'Hire')}</Button>{a.status !== 'shortlisted' && <Button size="sm" variant="soft" onClick={() => act(a, 'shortlist')}>{t('camp.shortlist', 'Shortlist')}</Button>}<Button size="sm" variant="ghost" onClick={() => act(a, 'reject')}>{t('camp.pass', 'Pass')}</Button></div>}</Card>
          </div>)}</div>)}
        {tab === 'bookings' && (bookings.length === 0 ? <Empty icon="calendar" title={t('camp.no_bookings', 'No bookings from this campaign yet')} />
          : <div className="card divide-y divide-line" style={{ padding: 0 }}>{bookings.map((b: any) => <Link key={b.id} href={`/app/bookings/${b.id}`} className="flex justify-between p-4 hover:bg-surface2"><span>{b.title}</span><StateBadge s={b.state} /></Link>)}</div>)}
      </div>
      <aside><Card className="space-y-4 text-sm lg:sticky lg:top-24">
        <div><div className="text-muted mb-1">{t('camp.brief', 'Brief')}</div><p className="whitespace-pre-line">{c.description}</p></div>
        {c.deliverables?.length > 0 && <div><div className="text-muted mb-1">{t('camp.deliverables', 'Deliverables')}</div><ul>{c.deliverables.map((d: any, i: number) => <li key={i}>{d.qty} × {deliverableLabel(d.type)}</li>)}</ul></div>}
        {c.budget[1] > 0 && <div><div className="text-muted mb-1">{t('camp.budget', 'Budget')}</div>{rupees(c.budget[0])} – {rupees(c.budget[1])}</div>}
        {(c.dates[0] || c.dates[1]) && <div><div className="text-muted mb-1">{t('camp.dates', 'Dates')}</div>{c.dates[0]} → {c.dates[1]}</div>}
        {c.dos && <div><div className="text-muted mb-1">{t('camp.dos', 'Do’s')}</div><p className="whitespace-pre-line">{c.dos}</p></div>}
        {c.donts && <div><div className="text-muted mb-1">{t('camp.donts', 'Don’ts')}</div><p className="whitespace-pre-line">{c.donts}</p></div>}
      </Card></aside>
    </div>
  </>;
}
