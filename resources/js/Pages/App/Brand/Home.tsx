import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import CreatorCard from '@/Components/CreatorCard';
import { StateBadge } from '@/Components/booking';
import { BookingCard } from '@/Components/bookingFlow';
import KMark from '@/Components/KMark';
import { Avatar, Button, Card, I, Progress, SectionHead, Title } from '@/Components/ui';
import { cx, rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

const FLOW = ['requested', 'accepted', 'paid', 'in_progress', 'delivered', 'completed'];
const AT: Record<string, number> = { countered: 0, payment_pending: 1, revision_requested: 3, approved: 5, payout_released: 5 };
const stepOf = (s: string) => AT[s] ?? Math.max(0, FLOW.indexOf(s));

/** Brand home: one hero to search, what needs you, live collabs with progress, and creators picked from what you browse. */
export default function BrandHome({ greeting, stats, todo, bookings, recommended, wallet, plan, checklist, categories, interests }: any) {
  const t = useT();
  const [q, setQ] = useState('');
  const done = checklist.filter((c: any) => c.done).length;
  const hour = new Date().getHours();
  const hello = hour < 12 ? t('home.morning', 'Good morning') : hour < 17 ? t('home.afternoon', 'Good afternoon') : t('home.evening', 'Good evening');
  const actionLabel: any = { pay: t('home.pay', 'Pay to confirm'), approve: t('home.review', 'Review delivery'), accept_counter: t('home.counter', 'New price offered') };
  const search = (e: any) => { e.preventDefault(); router.visit('/app/discover', { data: q ? { q } : {} }); };
  const chips = interests?.categories?.length ? interests.categories : categories.slice(0, 5);
  const tiles = [
    { label: t('home.active', 'Active bookings'), value: stats.active, icon: 'calendar-check', href: '/app/bookings', tone: 'brand' },
    { label: t('home.spend', 'Spent this month'), value: rupees(stats.spend), icon: 'indian-rupee-sign', href: '/app/invoices', tone: 'accent' },
    { label: t('home.saved', 'Saved creators'), value: stats.saved, icon: 'heart', href: '/app/shortlists', tone: 'pop' },
  ];
  const live = bookings.filter((b: any) => !['completed', 'cancelled', 'rejected', 'expired', 'refunded'].includes(b.state));

  return <>
    <Title>{t('nav.home', 'Home')}</Title>

    {/* Hero: greet + search, app-style */}
    <section className="k-hero relative overflow-hidden rounded-xl p-5 sm:p-8 text-white mb-6" style={{ background: 'linear-gradient(135deg, rgb(10 14 12) 0%, rgb(14 40 26) 55%, rgb(20 74 44) 100%)' }}>
      <KMark motion="none" className="k-watermark" size="100%" />
      <div aria-hidden className="absolute -right-16 -top-20 size-72 rounded-full blur-3xl opacity-40" style={{ background: 'rgb(var(--brand))' }} />
      <div aria-hidden className="absolute -left-10 -bottom-24 size-60 rounded-full blur-3xl opacity-20" style={{ background: 'rgb(var(--pop))' }} />
      <div className="relative flex items-center gap-3">
        <Avatar src={greeting.logo} name={greeting.business || greeting.name} size={44} className="ring-2 ring-white/20" />
        <div className="min-w-0"><div className="text-sm text-white/70 truncate">{hello} · {greeting.business}{greeting.city && ` · ${greeting.city}`}</div>
          <h1 className="font-display text-[clamp(1.6rem,5vw,2.4rem)] font-extrabold leading-tight" style={{ letterSpacing: '-.035em' }}>{t('home.hi', 'Namaste, :name', { name: greeting.name })}</h1></div>
      </div>
      <form onSubmit={search} className="relative mt-5 flex items-center gap-2 rounded-full bg-white/95 p-1.5 pl-4 shadow-lg">
        <I n="magnifying-glass" className="text-neutral-500" />
        <input value={q} onChange={(e) => setQ(e.target.value)} placeholder={t('home.search_ph', 'Search creators, city or category')} className="flex-1 min-w-0 bg-transparent outline-none text-[15px] text-neutral-900 placeholder:text-neutral-500" aria-label={t('home.find', 'Find creators')} />
        <button className="btn btn-primary h-10 px-4 sm:px-5 shrink-0"><span className="hidden sm:inline">{t('home.find', 'Find creators')}</span><I n="arrow-right" className="sm:hidden" /></button>
      </form>
      <div className="relative mt-3 flex gap-2 overflow-x-auto no-scrollbar -mx-1 px-1">
        {chips.map((c: any) => <Link key={c.slug} href={`/app/discover?category=${c.slug}`} className="shrink-0 inline-flex items-center gap-1.5 h-8 px-3 rounded-full bg-white/10 hover:bg-white/20 text-[13px] text-white/90 border border-white/10">{c.icon && <I n={c.icon} className="text-xs" />}{c.name}</Link>)}
      </div>
    </section>

    {todo.length > 0 && <section className="mb-6"><SectionHead title={<span className="flex items-center gap-2">{t('home.needs_you', 'Needs your action')}<span className="badge badge-pop">{todo.length}</span></span>} className="!mb-3" />
      <div className="grid gap-2.5 sm:grid-cols-2">{todo.map((b: any) => <Link key={b.id} href={`/app/bookings/${b.id}`} className="card p-3.5 flex items-center gap-3 border-brand/50 shadow-[inset_3px_0_0_rgb(var(--brand))] active:scale-[.99] transition">
        <Avatar src={b.other.avatar} name={b.other.name} size={44} />
        <div className="flex-1 min-w-0"><div className="font-semibold truncate">{b.title}</div><div className="text-sm text-muted truncate">{b.other.name} · {rupees(b.amount)}</div></div>
        <span className="btn btn-primary btn-sm shrink-0">{actionLabel[b.action]}</span></Link>)}</div></section>}

    {done < checklist.length && <section className="card p-4 sm:p-5 mb-6">
      <div className="flex items-center justify-between gap-3"><div><h2 className="font-display font-bold text-lg leading-tight">{t('home.setup', 'Get your first collab live')}</h2>
        <p className="text-sm text-muted">{t('home.setup_sub', ':d of :n done', { d: done, n: checklist.length })}</p></div>
        <span className="font-display text-2xl font-extrabold text-brandink tabular-nums">{Math.round((done / checklist.length) * 100)}%</span></div>
      <Progress value={(done / checklist.length) * 100} className="mt-3" />
      <div className="mt-3 flex gap-2 overflow-x-auto no-scrollbar -mx-1 px-1">{checklist.filter((c: any) => !c.done).map((c: any) => <Link key={c.key} href={c.url} className="chip shrink-0"><I n="circle" className="text-[9px] text-muted" />{t('home.check_' + c.key, c.key)}<I n="chevron-right" className="text-[9px] text-muted" /></Link>)}</div>
    </section>}

    {/* Numbers in one compact row (no big empty boxes on phones) */}
    <div className="grid grid-cols-3 gap-2 mb-6">
      {tiles.map((x) => <Link key={x.label} href={x.href} className="card px-3 py-3 hover:border-linestrong transition text-center sm:text-left sm:flex sm:items-center sm:gap-3">
        <span className={cx('hidden sm:grid size-9 place-items-center rounded-full shrink-0', x.tone === 'brand' ? 'bg-brand/15 text-brandink' : `bg-${x.tone}/15 text-${x.tone}`)}><I n={x.icon} /></span>
        <div className="min-w-0"><div className="font-display text-xl sm:text-2xl font-bold tabular-nums leading-tight">{x.value}</div>
          <div className="text-[11.5px] sm:text-[13px] text-muted leading-tight mt-0.5">{x.label}</div></div>
      </Link>)}
    </div>

    <div className="min-w-0 space-y-8">
      {live.length > 0 && <section><SectionHead title={t('home.live', 'Your collabs')} sub={t('home.live_sub', 'Track every booking from request to payout')} className="!mb-3" action={<Link href="/app/bookings" className="text-sm text-brandink">{t('common.see_all', 'See all')}</Link>} />
        <div className="grid gap-2.5 sm:grid-cols-2">{live.slice(0, 4).map((b: any) => <BookingCard key={b.id} b={b} href={`/app/bookings/${b.id}`} viewer="brand" t={t} />)}</div></section>}

      <section><SectionHead title={greeting.city ? t('home.near_title', 'Creators in & around :city', { city: greeting.city }) : t('home.for_you', 'Creators for you')}
        sub={interests?.categories?.length ? t('home.r_for_you_sub', 'Based on what you browse and book') : t('home.near_sub2', 'Local creators who can visit your place')}
        action={<Button href="/app/discover" variant="link">{t('common.see_all', 'See all')}</Button>} className="!mb-3" />
        {recommended.length === 0 ? <Card className="text-center py-10"><I n="location-dot" className="text-2xl text-muted" />
          <p className="mt-2 font-semibold">{greeting.city ? t('home.none_city', 'No creators in :city yet', { city: greeting.city }) : t('home.empty', 'Nothing to show yet — check back soon.')}</p>
          <p className="text-sm text-muted mt-1">{t('home.none_city_sub', 'New creators join every week. You can also look in another city.')}</p>
          <Button href="/creators?city=all" variant="soft" size="sm" className="mt-3" icon="globe">{t('dir.all_cities', 'See all cities')}</Button></Card>
          : <div className="flex gap-3 overflow-x-auto no-scrollbar snap-x -mx-4 px-4 sm:mx-0 sm:px-0 sm:grid sm:grid-cols-3 xl:grid-cols-4 sm:overflow-visible">{recommended.slice(0, 8).map((c: any) => <div key={c.id} className="snap-start shrink-0 w-[46%] sm:w-auto"><CreatorCard c={c} /></div>)}</div>}</section>

      {bookings.length === 0 && <section className="card p-5"><h2 className="font-display font-bold text-lg mb-3">{t('home.how_title', 'How Kuyoto works')}</h2>
        <ol className="grid gap-3 sm:grid-cols-4">{[['magnifying-glass', t('home.how1', 'Pick a local creator')], ['paper-plane', t('home.how2', 'Send your request — free')], ['lock', t('home.how3', 'Pay safely when they accept')], ['circle-check', t('home.how4', 'Approve the post — then they get paid')]].map(([ic, txt], i) =>
          <li key={i} className="flex sm:flex-col items-center sm:items-start gap-3"><span className="size-10 shrink-0 grid place-items-center rounded-full bg-brand/15 text-brandink"><I n={ic} /></span><span className="text-sm"><b className="text-muted mr-1">{i + 1}.</b>{txt}</span></li>)}</ol></section>}

      <section><SectionHead title={t('home.browse', 'Browse by category')} className="!mb-3" />
        <div className="flex flex-wrap gap-2">{categories.map((c: any) => <Link key={c.slug} href={`/app/discover?category=${c.slug}`} className="chip">{c.icon && <I n={c.icon} className="text-xs text-brandink" />}{c.name}</Link>)}</div></section>

      {bookings.length > 0 && <section><SectionHead title={t('home.recent', 'Recent bookings')} className="!mb-2" action={<Link href="/app/bookings" className="text-sm text-brandink">{t('common.all', 'All')}</Link>} />
        <Card style={{ padding: 0 }}><ul className="divide-y divide-line">{bookings.map((b: any) => <li key={b.id}><Link href={`/app/bookings/${b.id}`} className="flex items-center gap-3 px-4 py-3 hover:bg-surface2">
          <Avatar src={b.other.avatar} name={b.other.name} size={36} /><div className="flex-1 min-w-0"><div className="text-sm font-medium truncate">{b.title}</div><div className="text-xs text-muted truncate">{b.other.name}</div></div><StateBadge s={b.state} /></Link></li>)}</ul></Card></section>}
    </div>
  </>;
}
