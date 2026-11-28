import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { StateBadge } from '@/Components/booking';
import { LineChart, daySeries } from '@/Components/Charts';
import { Alert, Button, Card, Copy, I, Modal, Progress, SectionHead, Stat, Title, Toggle } from '@/Components/ui';
import { cx, rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';
import KMark from '@/Components/KMark';

export default function CreatorHome(p: any) {
  const t = useT();
  const { greeting: g, money, requests, bookings, performance: perf, strength, listed, listing_needs, campaigns, calendar, tasks, tips, plan, strikes } = p;
  const [custom, setCustom] = useState(false);
  const [order, setOrder] = useState<string[]>(p.widgets);
  const [hidden, setHidden] = useState<string[]>(p.hiddenWidgets);
  const growth = money.last_month ? Math.round(((money.month - money.last_month) / money.last_month) * 100) : null;
  const W: Record<string, any> = {
    earnings: <section key="earnings" className="k-hero lg:col-span-2 relative overflow-hidden rounded-lg p-5 sm:p-6 text-white" style={{ background: 'linear-gradient(135deg, rgb(12 17 14) 0%, rgb(16 44 28) 60%, rgb(22 78 46) 100%)' }}>
      <div aria-hidden className="absolute -right-10 -top-16 size-56 rounded-full blur-3xl opacity-40" style={{ background: 'rgb(var(--brand))' }} />
      <KMark motion="none" className="k-watermark" size="100%" />
      <div className="relative flex flex-wrap items-start justify-between gap-3"><div className="min-w-0"><div className="text-sm text-white/70">{t('ch.available', 'Ready to withdraw')}</div><div className="font-display text-[clamp(2rem,9vw,3rem)] font-extrabold tabular-nums leading-none mt-2">{rupees(money.available)}</div></div>
        <Link href="/creator/earnings" className="btn btn-sm shrink-0" style={{ background: 'rgb(91 229 132)', color: 'rgb(6 32 15)' }}><I n="money-bill-transfer" />{t('ch.withdraw', 'Withdraw')}</Link></div>
      <div className="relative grid grid-cols-2 sm:grid-cols-3 gap-x-4 gap-y-3 mt-6 pt-4 border-t border-white/15 text-sm"><div><div className="text-white/60 text-xs">{t('ch.held', 'Held (in progress)')}</div><div className="font-semibold tabular-nums mt-0.5">{rupees(money.pending)}</div></div><div><div className="text-white/60 text-xs">{t('ch.month', 'This month')}</div><div className="font-semibold tabular-nums mt-0.5">{rupees(money.month)} {growth !== null && <span className={growth >= 0 ? 'text-emerald-300 text-xs' : 'text-red-300 text-xs'}>{growth >= 0 ? '+' : ''}{growth}%</span>}</div></div>
        {money.dues > 0 && <div><div className="text-white/60 text-xs">{t('ch.dues', 'Commission due')}</div><div className="font-semibold text-amber-300 tabular-nums mt-0.5">{rupees(money.dues)}</div></div>}</div></section>,
    requests: <Card key="requests"><SectionHead title={t('ch.requests', 'New requests')} className="!mb-3" action={requests.length > 0 && <span className="badge badge-pop">{requests.length}</span>} />
      {requests.length === 0 ? <p className="text-sm text-muted">{t('ch.no_requests', 'No new requests. A complete profile gets 3× more.')}</p>
        : <ul className="space-y-2">{requests.slice(0, 4).map((b: any) => <li key={b.id}><Link href={`/creator/bookings/${b.id}`} className="flex items-center gap-3 rounded-md border border-line p-3 hover:border-brand"><img src={b.other.avatar || '/images/avatar-placeholder.svg'} alt="" className="size-10 rounded-full object-cover" />
          <div className="flex-1 min-w-0"><div className="font-medium truncate">{b.other.name}</div><div className="text-xs text-muted truncate">{b.title}</div></div><b className="font-display">{rupees(b.amount)}</b></Link></li>)}</ul>}</Card>,
    strength: <Card key="strength"><div className="flex items-center justify-between"><h3 className="font-display font-bold">{t('ch.strength', 'Profile strength')}</h3><b className="font-display text-2xl">{strength.score}%</b></div><Progress value={strength.score} className="mt-3" tone={strength.score >= 80 ? 'brand' : 'accent'} />
      <ul className="mt-4 space-y-1.5">{strength.missing.slice(0, 4).map((m: any) => <li key={m.key}><Link href={m.url} className="flex items-center justify-between text-sm py-1 hover:text-brandink"><span><I n="plus" className="text-muted mr-2 text-xs" />{t('ch.add_' + m.key, m.key)}</span><I n="chevron-right" className="text-xs text-muted" /></Link></li>)}</ul>
      {strength.missing.length === 0 && <p className="text-sm text-success mt-3"><I n="circle-check" /> {t('ch.complete', 'Looking great!')}</p>}</Card>,
    performance: <Card key="performance" className="lg:col-span-2"><SectionHead title={t('ch.performance', 'Profile views (14 days)')} className="!mb-2" />
      <LineChart data={daySeries(perf.views_series, 14)} height={140} />
      <div className="grid grid-cols-4 gap-3 mt-4 text-center text-sm">{[[perf.appearances, t('ch.appearances', 'In search')], [perf.rating ? <span className="inline-flex items-center gap-1">{perf.rating.toFixed(1)}<I n="star" className="text-accent text-xs" /></span> : '—', t('ch.rating', 'Rating')], [perf.response ? perf.response + 'm' : '—', t('ch.reply', 'Reply time')], [perf.trust, t('ch.trust', 'Trust score')]].map(([v, l]: any) => <div key={l}><div className="font-display text-lg font-bold">{v}</div><div className="text-xs text-muted">{l}</div></div>)}</div></Card>,
    bookings: <Card key="bookings"><SectionHead title={t('ch.active', 'Active bookings')} className="!mb-3" action={<Link href="/creator/bookings" className="text-sm text-brandink">{t('common.all', 'All')}</Link>} />
      {bookings.length === 0 ? <p className="text-sm text-muted">{t('ch.no_active', 'Nothing in progress.')}</p> : <ul className="divide-y divide-line -mx-1">{bookings.map((b: any) => <li key={b.id}><Link href={`/creator/bookings/${b.id}`} className="flex items-center justify-between gap-3 px-1 py-2.5 text-sm"><span className="truncate">{b.title}</span><StateBadge s={b.state} /></Link></li>)}</ul>}</Card>,
    campaigns: campaigns.length > 0 && <Card key="campaigns"><SectionHead title={t('ch.campaigns', 'Open campaigns near you')} className="!mb-3" action={<Link href="/creator/campaigns" className="text-sm text-brandink">{t('common.all', 'All')}</Link>} />
      <ul className="space-y-2">{campaigns.map((c: any) => <li key={c.id}><Link href={`/creator/campaigns/${c.id}`} className="flex items-center gap-3 rounded-md border border-line p-3 hover:border-linestrong"><img src={c.logo || '/images/avatar-placeholder.svg'} alt="" className="size-9 rounded-full object-cover" /><div className="min-w-0 flex-1"><div className="text-sm font-medium truncate">{c.title}</div><div className="text-xs text-muted">{c.brand}{c.budget[1] > 0 && ` · up to ${rupees(c.budget[1])}`}</div></div></Link></li>)}</ul></Card>,
    calendar: calendar && <Card key="calendar"><SectionHead title={t('ch.calendar', 'Coming up')} className="!mb-3" action={<Link href="/creator/tool/content" className="text-sm text-brandink">{t('ch.planner', 'Planner')}</Link>} />
      {calendar.length === 0 ? <p className="text-sm text-muted">{t('ch.no_content', 'Plan your next posts in the content planner.')}</p> : <ul className="space-y-2 text-sm">{calendar.map((c: any) => <li key={c.id} className="flex justify-between gap-3"><span className="truncate">{c.title}</span><span className="text-muted shrink-0">{new Date(c.due_at).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' })}</span></li>)}</ul>}</Card>,
    tasks: tasks && <Card key="tasks"><SectionHead title={t('ch.tasks', 'To-do')} className="!mb-3" action={<Link href="/creator/tool/tasks" className="text-sm text-brandink">{t('common.all', 'All')}</Link>} />
      {tasks.length === 0 ? <p className="text-sm text-muted">{t('ch.no_tasks', 'All clear.')}</p> : <ul className="space-y-2">{tasks.map((x: any) => <li key={x.id} className="flex items-center gap-3 text-sm"><button onClick={() => router.put(`/creator/tool/tasks/${x.id}`, { done: true }, { preserveScroll: true })} className="size-5 rounded-full border-2 border-linestrong hover:border-brand" aria-label="Done" />{x.title}</li>)}</ul>}</Card>,
    tips: tips.length > 0 && <Card key="tips" className="bg-brand/[.06]"><h3 className="font-display font-bold mb-2"><I n="lightbulb" className="text-accent" /> {t('ch.tip', 'Tip')}</h3><p className="text-sm">{tips[new Date().getDate() % tips.length]}</p></Card>,
  };
  const savePrefs = (o: string[], h: string[]) => router.put('/creator/dashboard-prefs', { widgets: o, hidden: h }, { preserveScroll: true, preserveState: true });
  const move = (k: string, d: number) => { const i = order.indexOf(k); const j = i + d; if (j < 0 || j >= order.length) return; const o = [...order]; [o[i], o[j]] = [o[j], o[i]]; setOrder(o); savePrefs(o, hidden); };
  return <>
    <Title>{t('nav.home', 'Home')}</Title>
    <section className="card p-4 sm:p-5 mb-4">
      <div className="flex items-center gap-3.5">
        <Link href="/creator/profile#photo" className="relative shrink-0"><img src={g.photo} alt="" className="size-14 sm:size-16 rounded-2xl object-cover ring-2 ring-brand/40" />
          <span className={cx('absolute -bottom-1 -right-1 size-4 rounded-full border-2 border-elevated', listed && !g.vacation ? 'bg-success' : 'bg-warning')} aria-hidden /></Link>
        <div className="min-w-0 flex-1">
          <h1 className="font-display text-[1.3rem] min-[360px]:text-[1.5rem] sm:text-[2rem] font-extrabold leading-tight truncate" style={{ letterSpacing: '-.035em' }}>{t('home.hi', 'Namaste, :name', { name: g.name })}</h1>
          <span className={cx('badge mt-1', listed && !g.vacation ? 'badge-brand' : 'badge-accent')}><I n={listed && !g.vacation ? 'circle-check' : 'eye-slash'} />{listed ? (g.vacation ? t('ch.on_break_short', 'On a break') : t('ch.live', 'Live in search')) : t('ch.not_listed', 'You are not in search yet')}</span>
        </div>
        <button onClick={() => setCustom(true)} className="btn-icon shrink-0" aria-label={t('ch.customise', 'Customise')} title={t('ch.customise', 'Customise')}><I n="sliders" /></button>
      </div>
      <div className="mt-4 grid grid-cols-[1fr_auto] gap-2 items-center">
        <div className="rounded-full border border-line px-3 h-11 flex items-center whitespace-nowrap overflow-hidden [&_span]:whitespace-nowrap"><Toggle checked={!g.vacation} onChange={(v) => router.put('/creator/dashboard-prefs', { vacation: !v }, { preserveScroll: true })} label={g.vacation ? t('ch.paused', 'Bookings paused') : t('ch.available_toggle', 'Taking bookings')} /></div>
        <Copy text={g.url} label={t('ch.share_short', 'Share')} className="h-11" />
      </div>
    </section>
    {requests.length > 0 && <Link href={`/creator/bookings/${requests[0].id}`} className="mb-4 flex items-center gap-3.5 rounded-xl border border-brand/40 p-4 active:scale-[.99] transition" style={{ background: 'linear-gradient(135deg, rgb(var(--brand) / .16), rgb(var(--brand) / .03))' }}>
      <span className="relative size-12 shrink-0 grid place-items-center rounded-2xl bg-brand text-onbrand text-lg"><I n="bell" /><span className="absolute -top-1 -right-1 min-w-5 h-5 px-1 grid place-items-center rounded-full bg-pop text-white text-[11px] font-bold">{requests.length}</span></span>
      <span className="flex-1 min-w-0"><span className="block font-display font-bold text-lg leading-tight">{t('ch.requests_n', ':n new request(s)', { n: requests.length })}</span><span className="block text-sm text-muted truncate">{requests[0].other.name} · {rupees(requests[0].amount)} — {t('ch.reply_fast', 'reply fast to win it')}</span></span>
      <span className="btn btn-primary btn-sm shrink-0">{t('nh.reply', 'Reply now')}</span>
    </Link>}
    {g.status === 'suspended' && <Alert tone="danger" className="mb-4" title={t('ch.suspended', 'Your account is suspended')} action={<Button href="/creator/moderation" size="sm">{t('ch.see_why', 'See why')}</Button>} />}
    {g.hidden_until && <Alert tone="warning" className="mb-4" title={t('ch.hidden', 'Hidden from search until :d', { d: g.hidden_until })} action={<Button href="/creator/moderation" size="sm" variant="soft">{t('ch.details', 'Details')}</Button>} />}
    {!listed && <Alert tone="accent" className="mb-4" title={t('ch.not_listed', 'You are not in search yet')}>{t('ch.not_listed_text', 'Add a face photo')}{listing_needs.length > 0 && ` + ${listing_needs.map((n: string) => t('verify.type_' + n, n)).join(', ')}`}. <Link href="/creator/profile" className="underline">{t('ch.fix', 'Fix now')}</Link></Alert>}
    {strikes > 0 && <Alert tone="warning" className="mb-4">{t('ch.strikes', 'You have :n active strike(s). Keep contact details off Kuyoto to avoid suspension.', { n: strikes })}</Alert>}
    {plan.trial && <Alert tone="brand" className="mb-4" title={t('ch.trial', 'Pro trial active')} action={<Button href="/creator/plan" size="sm" variant="soft">{t('plan.keep', 'Keep Pro')}</Button>} />}
    <nav aria-label="Quick actions" className="grid grid-cols-4 sm:grid-cols-5 gap-2 mb-5">
      {[['/creator/profile', 'id-badge', t('ch.q_profile', 'Edit profile'), 'brand'], ['/creator/rates', 'tags', t('ch.q_rates', 'Rates'), 'accent'], ['/creator/portfolio', 'images', t('ch.q_work', 'Add work'), 'pop'], ['/creator/verification', 'shield-halved', t('ch.q_verify', 'Get verified'), 'info'], ['/creator/earnings', 'wallet', t('nav.earnings', 'Earnings'), 'brand']].map(([href, icon, label, tone], i) =>
        <Link key={href} href={href} className={cx('flex flex-col items-center gap-1.5 rounded-lg py-3 px-1 hover:bg-surface2 active:scale-95 transition text-center', i === 4 && 'hidden sm:flex')}><span className={`size-11 grid place-items-center rounded-2xl bg-${tone}/15 text-${tone} text-lg`}><I n={icon} /></span><span className="text-[11.5px] font-medium leading-tight">{label}</span></Link>)}
    </nav>
    <div className="grid gap-4 lg:grid-cols-3">{order.filter((k) => !hidden.includes(k)).map((k) => W[k]).filter(Boolean)}</div>
    <Modal open={custom} onClose={() => setCustom(false)} title={t('ch.customise', 'Customise dashboard')}>
      <ul className="space-y-2">{order.map((k) => <li key={k} className="flex items-center gap-3 rounded-md border border-line p-3">
        <Toggle checked={!hidden.includes(k)} onChange={(v) => { const h = v ? hidden.filter((x) => x !== k) : [...hidden, k]; setHidden(h); savePrefs(order, h); }} label={t('ch.w_' + k, k)} />
        <span className="ml-auto flex gap-1"><button className="btn-icon size-8" onClick={() => move(k, -1)} aria-label="Up"><I n="arrow-up" /></button><button className="btn-icon size-8" onClick={() => move(k, 1)} aria-label="Down"><I n="arrow-down" /></button></span></li>)}</ul>
    </Modal>
  </>;
}
