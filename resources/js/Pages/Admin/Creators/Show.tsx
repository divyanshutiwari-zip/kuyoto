import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { StateBadge } from '@/Components/booking';
import { Alert, Avatar, Badge, Button, Card, Dropdown, Field, I, Input, MenuLink, Modal, PageHeader, Select, Stat, Tabs, Textarea, Title } from '@/Components/ui';
import { confirm } from '@/lib/swal';
import { deliverableLabel, rupees, stateTone } from '@/lib/format';
import { r } from '@/lib/route';
import { useAdmin } from '@/Layouts/AdminShell';

export default function CreatorShow({ creator: c, socials, rates, portfolio, strikes, bookings, wallet, verifications, plans, quality, can_sync }: any) {
  const { can } = useAdmin();
  const [tab, setTab] = useState('overview');
  const [planOpen, setPlanOpen] = useState(false);
  const act = async (a: string, ask?: string, input = false) => {
    let data: any = {};
    if (ask) { const v = await confirm(ask, '', { input: input ? 'text' : undefined, placeholder: 'Reason (shown to the creator)', danger: ['suspend', 'ban', 'strike'].includes(a) }); if (v === false) return; if (input) data.reason = v; }
    router.post(r('admin.creators.act', { influencer: c.public_id, action: a }), data, { preserveScroll: true });
  };
  return <>
    <Title>{c.name}</Title>
    <PageHeader back={r('admin.creators')} title={<span className="flex items-center gap-3"><Avatar src={c.photo} name={c.name} size={48} /><span>{c.name}{c.is_verified && <I n="circle-check" className="text-brand text-lg ml-2" />}<span className="block text-sm text-muted font-body font-normal">@{c.username} · {c.city}</span></span></span>}
      actions={can('creators.edit') && <><Button variant="ghost" href={c.url} external icon="eye" size="sm">Public profile</Button>
        <Dropdown trigger={<Button size="sm" icon="bolt">Actions</Button>}>
          {c.is_verified ? <MenuLink icon="circle-xmark" onClick={() => act('unverify', 'Remove verified badge?')}>Remove badge</MenuLink> : <MenuLink icon="circle-check" onClick={() => act('verify', 'Give verified badge?')}>Give verified badge</MenuLink>}
          <MenuLink icon="flag" onClick={() => act('ambassador')}>{c.is_ambassador ? 'Remove city ambassador' : 'Make city ambassador'}</MenuLink>
          <MenuLink icon="medal" onClick={() => act('level')}>Recalculate level</MenuLink>
          {can_sync && <MenuLink icon="rotate" onClick={() => act('sync')}>Refresh follower counts</MenuLink>}
          <MenuLink icon="user-shield" onClick={() => act('trusted')}>{c.is_trusted ? 'Remove trusted' : 'Mark trusted (tester)'}</MenuLink>
          {c.is_featured ? <MenuLink icon="star" onClick={() => act('unfeature')}>Unfeature</MenuLink> : <MenuLink icon="star" onClick={() => act('feature', 'Feature for 30 days?')}>Feature (30 days)</MenuLink>}
          {c.hidden_until ? <MenuLink icon="eye" onClick={() => act('unhide')}>Unhide</MenuLink> : <MenuLink icon="eye-slash" onClick={() => act('hide', 'Hide from search for 7 days?', true)}>Hide 7 days</MenuLink>}
          <MenuLink icon="triangle-exclamation" onClick={() => act('strike', 'Issue a strike?', true)}>Issue strike</MenuLink>
          <MenuLink icon="gem" onClick={() => setPlanOpen(true)}>Assign plan</MenuLink>
          <MenuLink icon="shield-halved" onClick={() => act('trust')}>Recompute trust</MenuLink>
          {c.commission_due > 0 && <MenuLink icon="eraser" onClick={() => act('clear-dues', 'Clear commission dues?')}>Clear dues</MenuLink>}
          <MenuLink icon="right-from-bracket" onClick={() => act('logout', 'Sign out all devices?')}>Sign out everywhere</MenuLink>
          {c.status === 'active' ? <><MenuLink icon="ban" danger onClick={() => act('suspend', 'Suspend this creator?', true)}>Suspend</MenuLink><MenuLink icon="skull" danger onClick={() => act('ban', 'Ban permanently?', true)}>Ban</MenuLink></>
            : <MenuLink icon="rotate-left" onClick={() => act('activate', 'Re-activate account?')}>Re-activate</MenuLink>}
        </Dropdown></>} />
    {c.status !== 'active' && <Alert tone="danger" className="mb-4" title={`Account ${c.status}`}>{c.status_reason}</Alert>}
    <div className="grid grid-cols-2 lg:grid-cols-6 gap-3 mb-6">
      {quality && <Stat label="Audience quality" value={quality.score ?? '—'} hint={quality.note} />}
      <Stat label="Trust" value={c.trust_score} /><Stat label="Profile" value={c.profile_strength + '%'} /><Stat label="Followers" value={Number(c.followers_count).toLocaleString('en-IN')} />
      <Stat label="Rating" value={c.rating ? Number(c.rating).toFixed(1) : '—'} hint={`${c.reviews_count} reviews`} /><Stat label="Wallet" value={rupees(wallet.balance)} hint={`${rupees(wallet.pending)} held`} /><Stat label="Plan" value={c.plan ?? 'free'} />
    </div>
    <Tabs value={tab} onChange={setTab} tabs={[{ value: 'overview', label: 'Overview' }, { value: 'bookings', label: 'Bookings', count: bookings.length }, { value: 'strikes', label: 'Strikes', count: strikes.length }, { value: 'verification', label: 'Verification', count: verifications.length }, { value: 'edit', label: 'Edit' }]} className="mb-5" />
    {tab === 'overview' && <div className="grid gap-4 lg:grid-cols-2">
      <Card><h2 className="font-display font-bold mb-3">Details</h2><dl className="grid grid-cols-2 gap-3 text-sm">{[['Email', c.email, c.email_verified], ['Phone', c.phone, c.phone_verified], ['Gender', c.gender], ['Age', c.age_band], ['Languages', c.languages], ['Joined', c.joined], ['Last active', c.last_active], ['Profile views', c.profile_views], ['Search appearances', c.search_appearances], ['Response (min)', c.response_minutes], ['Completion', c.completion_rate + '%'], ['Commission due', rupees(c.commission_due)]]
        .map(([k, v, ok]: any) => <div key={k}><dt className="text-muted">{k}</dt><dd className="truncate">{v ?? '—'} {ok === true && <I n="circle-check" className="text-brand text-xs" />}{ok === false && <I n="circle-xmark" className="text-muted text-xs" />}</dd></div>)}</dl>
        {c.bio && <p className="text-sm mt-4 whitespace-pre-line">{c.bio}</p>}</Card>
      <div className="space-y-4">
        <Card><h2 className="font-display font-bold mb-3">Platforms</h2>{socials.map((s: any) => <div key={s.platform} className="flex justify-between text-sm py-1.5"><a href={s.url} target="_blank" rel="noopener" className="text-brandink capitalize">{s.platform} @{s.handle}</a><span>{Number(s.followers).toLocaleString('en-IN')}{s.verified ? <I n="circle-check" className="text-brand ml-1" /> : s.proof ? <Badge tone="accent" className="ml-1">proof</Badge> : null}</span></div>)}</Card>
        <Card><h2 className="font-display font-bold mb-3">Packages</h2>{rates.map((x: any) => <div key={x.deliverable} className="flex justify-between text-sm py-1"><span>{deliverableLabel(x.deliverable)}{!x.active && <span className="text-muted"> (hidden)</span>}</span><span className="tabular-nums">{rupees(x.rate)} → brand {rupees(x.display)}</span></div>)}</Card>
        <Card><h2 className="font-display font-bold mb-3">Portfolio</h2><div className="grid grid-cols-4 gap-2">{portfolio.map((p: any) => <a key={p.id} href={p.url} target="_blank" rel="noopener" className="aspect-square rounded-xs overflow-hidden bg-surface2">{p.thumb && <img src={p.thumb} alt="" className="size-full object-cover" />}</a>)}</div></Card>
      </div></div>}
    {tab === 'bookings' && <Card pad={false} className="overflow-x-auto"><table className="table-k"><thead><tr><th>Booking</th><th className="text-right">Rate</th><th>State</th><th>Date</th></tr></thead>
      <tbody>{bookings.map((b: any) => <tr key={b.public_id}><td><Link href={r('admin.bookings.show', { booking: b.public_id })} className="hover:text-brandink">{b.title}</Link></td><td className="text-right tabular-nums">{rupees(b.quoted_rate)}</td><td><StateBadge s={b.state} /></td><td className="text-muted">{b.at}</td></tr>)}</tbody></table></Card>}
    {tab === 'strikes' && <Card className="divide-y divide-line" pad={false}>{strikes.length === 0 ? <p className="p-5 text-muted">No strikes.</p> : strikes.map((s: any) => <div key={s.id} className="p-4 flex justify-between gap-3"><div><div className="font-medium">{s.reason}</div><div className="text-xs text-muted">{s.source} · {s.action} · {s.at}</div></div>
      <div className="flex items-center gap-2"><Badge tone={s.active ? 'danger' : 'muted'}>{s.active ? 'active' : 'lifted'}</Badge>{s.active && can('trust.act') && <Button size="sm" variant="soft" onClick={() => router.post(r('admin.trust.lift', { strike: s.id }), {}, { preserveScroll: true })}>Lift</Button>}</div></div>)}</Card>}
    {tab === 'verification' && <Card className="divide-y divide-line" pad={false}>{verifications.map((v: any) => <div key={v.id} className="p-4 flex justify-between"><span className="capitalize">{v.type}</span><span><Badge tone={stateTone(v.status === 'approved' ? 'completed' : v.status)}>{v.status}</Badge> <span className="text-xs text-muted">{v.note}</span></span></div>)}
      <div className="p-4"><Button size="sm" variant="soft" href={r('admin.verifications')}>Open queue</Button></div></Card>}
    {tab === 'edit' && <EditForm c={c} />}
    {planOpen && <PlanModal plans={plans} onClose={() => setPlanOpen(false)} onSave={(d: any) => router.post(r('admin.creators.act', { influencer: c.public_id, action: 'plan' }), d, { preserveScroll: true, onSuccess: () => setPlanOpen(false) })} />}
  </>;
}

function EditForm({ c }: any) {
  const f = useForm({ name: c.name, bio: c.bio ?? '', status_reason: c.status_reason ?? '', featured_until: c.featured_until ?? '' });
  return <Card className="max-w-2xl space-y-4">
    <Field label="Name" error={f.errors.name}><Input value={f.data.name} onChange={(e: any) => f.setData('name', e.target.value)} /></Field>
    <Field label="Bio"><Textarea rows={5} value={f.data.bio} onChange={(e: any) => f.setData('bio', e.target.value)} /></Field>
    <Field label="Featured until"><Input type="date" value={f.data.featured_until} onChange={(e: any) => f.setData('featured_until', e.target.value)} /></Field>
    <Field label="Internal note / status reason"><Input value={f.data.status_reason} onChange={(e: any) => f.setData('status_reason', e.target.value)} /></Field>
    <Button loading={f.processing} onClick={() => f.put(r('admin.creators.update', { influencer: c.public_id }), { preserveScroll: true })}>Save</Button>
  </Card>;
}

export function PlanModal({ plans, onClose, onSave }: any) {
  const [plan, setPlan] = useState(plans[0]?.value ?? '');
  const [until, setUntil] = useState('');
  return <Modal open onClose={onClose} title="Assign plan" footer={<Button onClick={() => onSave({ plan_id: plan, until })}>Assign</Button>}>
    <Field label="Plan"><Select value={plan} onChange={(e: any) => setPlan(e.target.value)} options={plans} /></Field>
    <Field label="Until" optional className="mt-3" help="Empty = no end date"><Input type="date" value={until} onChange={(e: any) => setUntil(e.target.value)} /></Field>
  </Modal>;
}
