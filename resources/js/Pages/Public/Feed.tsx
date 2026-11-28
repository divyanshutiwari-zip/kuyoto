import { Link } from '@inertiajs/react';
import CreatorCard from '@/Components/CreatorCard';
import NearYou from '@/Components/NearYou';
import { I, Title } from '@/Components/ui';
import { cx, rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

const TONE: any = { accent: 'bg-accent/15 border-accent/40', brand: 'bg-brand/12 border-brand/40', pop: 'bg-pop/12 border-pop/40' };
const CAT = ['bg-pop/15 text-pop', 'bg-brand/15 text-brandink', 'bg-accent/20 text-accent', 'bg-info/15 text-info'];

/** Home for a logged-in brand or creator: their own things first, then rows to swipe. No sign-up pitches. */
export default function Feed({ feed }: any) {
  const t = useT();
  const hour = new Date().getHours();
  const hello = hour < 12 ? t('home.morning', 'Good morning') : hour < 17 ? t('home.afternoon', 'Good afternoon') : t('home.evening', 'Good evening');
  const stats = (feed.stats || []).filter(Boolean);
  return <div className="container-k pt-3 sm:pt-8 pb-6">
    <Title>{t('nav.home', 'Home')}</Title>

    <header className="flex items-start justify-between gap-3">
      <div className="min-w-0">
        <p className="text-sm text-muted">{hello},</p>
        <h1 className="font-display text-[clamp(1.5rem,6.4vw,2.5rem)] font-extrabold leading-[1.05] truncate" style={{ letterSpacing: '-.035em' }}>{feed.first}</h1>
      </div>
      <div className="flex flex-col items-end gap-1.5 shrink-0 pt-1">
        {feed.city && <span className="chip h-7 text-xs max-w-[132px]"><I n="location-dot" className="text-pop" /><span className="truncate">{feed.city}</span></span>}
        {feed.level && <Link href="/creator/level" className="chip chip-on h-7 text-xs"><I n="medal" />{feed.level.name}</Link>}
      </div>
    </header>

    {feed.search && <Link href="/creators" className="mt-4 flex items-center gap-3 h-[52px] rounded-full border border-linestrong bg-surface pl-4 pr-1.5 shadow-sm hover:border-brand transition">
      <I n="magnifying-glass" className="text-muted" /><span className="flex-1 min-w-0 truncate text-[15px] text-muted">{t('home.search_ph', 'Search creators, city or category')}</span>
      <span className="size-10 grid place-items-center rounded-full bg-brand text-onbrand"><I n="sliders" /></span></Link>}

    {feed.search && !feed.city && <NearYou className="mt-5 -mx-4 sm:-mx-6" />}

    {feed.alerts?.length > 0 && <div className="mt-4 grid gap-2 sm:grid-cols-2">{feed.alerts.map((a: any, i: number) =>
      <Link key={i} href={a.href} className={cx('flex items-center gap-3 rounded-lg border px-3.5 py-3', TONE[a.tone] ?? TONE.brand)}>
        <span className="size-9 shrink-0 grid place-items-center rounded-full bg-bg/60"><I n={a.icon} /></span>
        <span className="flex-1 min-w-0 text-[15px] font-semibold leading-snug">{a.text}</span><I n="chevron-right" className="text-muted text-sm" /></Link>)}</div>}

    {stats.length > 0 && <div className="mt-4 grid gap-2.5" style={{ gridTemplateColumns: `repeat(${stats.length}, minmax(0, 1fr))` }}>{stats.map((s: any, i: number) =>
      <Link key={i} href={s.href} className="card p-3 sm:p-4 min-w-0 hover:border-linestrong transition">
        <div className="flex items-center gap-1.5 text-[11px] sm:text-xs text-muted"><I n={s.icon} className="text-brandink" /><span className="truncate">{s.label}</span></div>
        <div className="mt-1 font-display text-lg sm:text-2xl font-bold tabular-nums truncate">{s.value}</div></Link>)}</div>}

    {feed.actions?.length > 0 && <nav aria-label={t('home.quick', 'Shortcuts')} className="mt-5 grid grid-cols-4 gap-y-4 gap-x-1 sm:flex sm:flex-wrap sm:gap-3">{feed.actions.slice(0, 8).map((a: any, i: number) =>
      <Link key={i} href={a.href} className="group flex flex-col sm:flex-row items-center gap-1.5 sm:gap-2 sm:chip sm:h-10 sm:px-4 min-w-0">
        <span className="size-12 sm:size-auto grid place-items-center rounded-2xl sm:rounded-none bg-surface2 sm:bg-transparent text-lg sm:text-sm text-brandink group-active:scale-95 transition"><I n={a.icon} /></span>
        <span className="text-[11px] sm:text-sm font-medium text-center leading-tight line-clamp-2 sm:line-clamp-1 w-full sm:w-auto">{a.label}</span></Link>)}</nav>}

    {feed.tips?.length > 0 && <div className="mt-6 card p-4">
      <div className="font-display font-bold flex items-center gap-2"><I n="list-check" className="text-brandink" />{t('home.tips', 'Get more bookings')}</div>
      <ul className="mt-2 divide-y divide-line">{feed.tips.map((x: any, i: number) => <li key={i}><Link href={x.href} className="flex items-center gap-3 py-2.5 text-[15px]"><span className="size-5 shrink-0 rounded-full border-2 border-linestrong" /><span className="flex-1 min-w-0">{x.text}</span><I n="chevron-right" className="text-muted text-sm" /></Link></li>)}</ul>
    </div>}

    {(feed.rails || []).map((r: any) => <section key={r.key} className="mt-7 sm:mt-10" aria-label={r.title}>
      <div className="flex items-end justify-between gap-3 mb-3">
        <h2 className="font-display text-lg sm:text-2xl font-bold leading-tight min-w-0" style={{ letterSpacing: '-.02em' }}>{r.title}</h2>
        {r.href && <Link href={r.href} className="shrink-0 text-sm font-semibold text-brandink">{t('common.see_all', 'See all')} <I n="chevron-right" className="text-xs" /></Link>}
      </div>
      <Rail r={r} role={feed.role} />
    </section>)}

    {(feed.rails || []).length === 0 && <div className="mt-10 text-center text-muted">{t('home.empty', 'Nothing to show yet — check back soon.')}</div>}
  </div>;
}

function Rail({ r, role }: any) {
  const t = useT();
  if (r.kind === 'creators') return <div className="rail-x">{r.items.map((c: any) => <div key={c.id} className="w-[158px] sm:w-[212px]"><CreatorCard c={c} dense showPrice={role === 'brand'} /></div>)}</div>;
  if (r.kind === 'categories') return <div className="rail-x">{r.items.map((c: any, i: number) => <Link key={c.slug} href={`/category/${c.slug}`} className="w-[84px] sm:w-[104px] text-center group">
    <span className={cx('mx-auto size-[68px] sm:size-20 grid place-items-center rounded-[22px] text-2xl overflow-hidden group-active:scale-95 transition', c.image ? 'bg-surface2' : CAT[i % CAT.length])}>
      {c.image ? <img src={c.image} alt="" loading="lazy" className="size-full object-cover" /> : <I n={c.icon || 'star'} />}</span>
    <span className="mt-1.5 block text-xs sm:text-sm font-medium truncate">{c.name}</span></Link>)}</div>;
  if (r.kind === 'standing') { const x = r.items[0];
    return <div className="card p-4 sm:p-6 grid gap-4 sm:grid-cols-[auto_1fr] sm:items-center bg-gradient-to-br from-brand/10 to-transparent">
      <div className="flex items-baseline gap-2"><span className="font-display text-5xl sm:text-6xl font-extrabold tabular-nums text-brandink" style={{ letterSpacing: '-.04em' }}>#{x.rank}</span><span className="text-sm text-muted">{t('home.of', 'of :n', { n: x.total })}</span></div>
      <div className="min-w-0"><div className="font-semibold">{t('home.standing_in', ':cat creators · :place', { cat: x.category, place: x.place })}</div><p className="text-sm text-muted mt-0.5">{x.hint}</p>
        {x.avg_rate && <dl className="mt-3 grid grid-cols-2 gap-2 text-sm max-w-sm"><div className="rounded-md bg-bg/60 border border-line p-2.5"><dt className="text-[11px] text-muted">{t('home.your_price', 'Your price')}</dt><dd className="font-display font-bold tabular-nums">{x.your_rate ?? '—'}</dd></div>
          <div className="rounded-md bg-bg/60 border border-line p-2.5"><dt className="text-[11px] text-muted">{t('home.avg_price', 'Others charge (avg)')}</dt><dd className="font-display font-bold tabular-nums">{x.avg_rate}</dd></div></dl>}</div>
    </div>; }
  if (r.kind === 'campaigns') return <div className="rail-x">{r.items.map((c: any) => <Link key={c.id} href={c.href} className="w-[236px] sm:w-[280px] card p-4 hover:border-brand transition">
    <div className="text-xs text-muted truncate">{c.brand}{c.city ? ` · ${c.city}` : ''}</div><div className="font-semibold mt-1 leading-snug line-clamp-2 min-h-[2.6em]">{c.title}</div>
    <div className="mt-3 flex items-center justify-between"><span className="font-display font-bold">{c.budget ? t('home.upto', 'Up to :a', { a: c.budget }) : t('home.open_budget', 'Open budget')}</span><span className="size-8 grid place-items-center rounded-full bg-brand text-onbrand text-sm"><I n="arrow-right" /></span></div></Link>)}</div>;
  if (r.kind === 'events') return <div className="rail-x">{r.items.map((e: any) => <Link key={e.slug} href={e.href} className="w-[220px] sm:w-[260px] card p-4 hover:border-brand transition">
    <div className="text-xs font-semibold text-brandink">{e.when}</div><div className="font-semibold mt-1 leading-snug line-clamp-2 min-h-[2.6em]">{e.title}</div>
    <div className="mt-3 flex items-center justify-between text-sm"><span className="text-muted truncate"><I n="location-dot" /> {e.city ?? '—'}</span><b>{e.price > 0 ? rupees(e.price) : t('events.free', 'Free')}</b></div></Link>)}</div>;
  if (r.kind === 'lessons') return <div className="rail-x">{r.items.map((l: any) => <Link key={l.slug} href={l.href} className="w-[220px] sm:w-[260px] card p-4 hover:border-brand transition">
    <span className="badge badge-muted"><I n="clock" /> {l.minutes} min</span><div className="font-semibold mt-2 leading-snug line-clamp-2 min-h-[2.6em]">{l.title}</div><p className="text-sm text-muted mt-1 line-clamp-2">{l.summary}</p></Link>)}</div>;
  return null;
}
