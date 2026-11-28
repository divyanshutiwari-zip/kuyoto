import { Link, router } from '@inertiajs/react';
import { Button, Card, Copy, I, PageHeader, Title } from '@/Components/ui';
import { cx, stateTone } from '@/lib/format';
import { useT } from '@/lib/i18n';

const iso = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

export default function Calendar({ month, bookings, blocks, feed }: any) {
  const t = useT();
  const [y, m] = month.split('-').map(Number);
  const first = new Date(y, m - 1, 1);
  const start = new Date(y, m - 1, 1 - ((first.getDay() + 6) % 7));
  const days = Array.from({ length: 42 }, (_, i) => new Date(start.getFullYear(), start.getMonth(), start.getDate() + i));
  const go = (d: number) => { const n = new Date(y, m - 1 + d, 1); router.get('/creator/calendar', { month: `${n.getFullYear()}-${String(n.getMonth() + 1).padStart(2, '0')}` }, { preserveScroll: true }); };
  const today = iso(new Date());
  const byDay = (d: string) => bookings.filter((b: any) => b.date === d);
  const busy = (d: string) => blocks.find((b: any) => b.from <= d && d <= b.to);
  const upcoming = [...bookings].filter((b: any) => b.date >= today).sort((a: any, b: any) => a.date.localeCompare(b.date));
  return <>
    <Title>{t('nav.calendar', 'Calendar')}</Title>
    <PageHeader title={t('nav.calendar', 'Calendar')} sub={t('cal.sub', 'Due dates of your bookings and the days you marked busy.')} actions={<Button href="/creator/profile#availability" variant="soft" icon="calendar-xmark">{t('cal.block', 'Mark busy days')}</Button>} />
    <div className="grid gap-5 lg:grid-cols-[1fr_320px]">
      <Card pad={false}>
        <div className="flex items-center justify-between p-4"><button className="btn-icon" onClick={() => go(-1)} aria-label="Previous month"><I n="chevron-left" /></button>
          <h2 className="font-display text-lg font-bold">{first.toLocaleDateString('en-IN', { month: 'long', year: 'numeric' })}</h2>
          <button className="btn-icon" onClick={() => go(1)} aria-label="Next month"><I n="chevron-right" /></button></div>
        <div className="grid grid-cols-7 text-center text-[11px] font-medium text-muted border-y border-line">{['M', 'T', 'W', 'T', 'F', 'S', 'S'].map((d, i) => <div key={i} className="py-1.5">{d}</div>)}</div>
        <div className="grid grid-cols-7">{days.map((d) => { const k = iso(d); const list = byDay(k); const blk = busy(k); const out = d.getMonth() !== m - 1;
          return <div key={k} className={cx('min-h-[58px] sm:min-h-[84px] border-b border-r border-line p-1 text-left', out && 'opacity-40', blk && 'bg-[repeating-linear-gradient(135deg,transparent,transparent_6px,rgb(var(--border))_6px,rgb(var(--border))_7px)]')} title={blk?.reason || undefined}>
            <div className={cx('size-6 grid place-items-center rounded-full text-xs tabular-nums', k === today && 'bg-brand text-onbrand font-bold')}>{d.getDate()}</div>
            <div className="mt-0.5 space-y-0.5">{list.slice(0, 2).map((b: any) => <Link key={b.id} href={`/creator/bookings/${b.id}`} className={`block truncate rounded px-1 text-[10px] sm:text-[11px] leading-4 badge-${stateTone(b.state)} bg-brand/15 text-brandink`}>{b.title}</Link>)}
              {list.length > 2 && <div className="text-[10px] text-muted">+{list.length - 2}</div>}</div>
          </div>; })}</div>
      </Card>
      <div className="space-y-5">
        <Card><h2 className="font-display font-bold mb-3">{t('cal.upcoming', 'Coming up')}</h2>
          {upcoming.length === 0 ? <p className="text-sm text-muted">{t('cal.none', 'No due dates this month.')}</p> : <ul className="space-y-2">{upcoming.slice(0, 8).map((b: any) => <li key={b.id}><Link href={`/creator/bookings/${b.id}`} className="flex items-center gap-3 text-sm hover:text-brandink">
            <span className="w-11 shrink-0 text-center rounded-md bg-surface2 py-1 leading-tight"><b className="block tabular-nums">{b.date.slice(8)}</b><span className="text-[10px] text-muted">{new Date(b.date).toLocaleDateString('en-IN', { month: 'short' })}</span></span>
            <span className="min-w-0"><span className="block truncate font-medium">{b.title}</span><span className="block truncate text-xs text-muted">{b.brand}</span></span></Link></li>)}</ul>}</Card>
        <Card><h2 className="font-display font-bold mb-1"><I n="calendar-plus" className="text-brand" /> {t('cal.sync', 'Add to Google Calendar')}</h2>
          <p className="text-sm text-muted mb-3">{t('cal.sync_text', 'Copy this private link, then in Google Calendar choose “Other calendars → From URL”. It updates by itself.')}</p>
          <Copy text={feed} label={t('cal.copy', 'Copy calendar link')} className="w-full" /></Card>
      </div>
    </div>
  </>;
}
