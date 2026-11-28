import { Link } from '@inertiajs/react';
import { StateBadge } from '@/Components/booking';
import { Button, Empty, I, PageHeader, Segmented, Title } from '@/Components/ui';
import { PillTabs } from '@/Components/app';
import { BookingCard } from '@/Components/bookingFlow';
import { useState } from 'react';
import { router } from '@inertiajs/react';
import { ago, cx, rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

const COLS = [['new', 'bell'], ['in_progress', 'clapperboard'], ['delivered', 'paper-plane'], ['paid', 'indian-rupee-sign'], ['closed', 'box-archive']];

export default function CreatorBookings({ columns, view }: any) {
  const t = useT();
  const total = Object.values(columns).reduce((s: number, c: any) => s + c.length, 0);
  const label: any = { new: t('kb.new', 'New'), in_progress: t('kb.doing', 'Doing'), delivered: t('kb.delivered', 'Delivered'), paid: t('kb.paid', 'Paid'), closed: t('kb.closed', 'Closed') };
  const Item = ({ b }: any) => <Link href={`/creator/bookings/${b.id}`} className="block rounded-md border border-line bg-bg p-3 hover:border-linestrong">
    <div className="flex items-center gap-2"><img src={b.other.avatar || '/images/avatar-placeholder.svg'} alt="" className="size-7 rounded-full object-cover" /><span className="text-sm font-medium truncate flex-1">{b.other.name}</span></div>
    <div className="text-sm mt-2 line-clamp-2">{b.title}</div>
    <div className="flex items-center justify-between mt-3"><b className="font-display tabular-nums">{rupees(b.amount)}</b><StateBadge s={b.state} /></div>
    {(b.due || b.state === 'requested') && <div className="text-[11px] text-muted mt-2">{b.state === 'requested' && b.expires ? <span className="text-warning"><I n="hourglass-half" /> {t('kb.reply_by', 'reply by')} {new Date(b.expires).toLocaleString('en-IN', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })}</span> : <><I n="calendar" /> {b.due}</>}</div>}
  </Link>;
  const [col, setCol] = useState<string>(() => COLS.map(([c]) => c).find((c) => columns[c].length) ?? 'new');
  return <>
    <Title>{t('nav.bookings', 'Bookings')}</Title>
    <PageHeader title={t('nav.bookings', 'Bookings')} sub={t('kb.sub', 'New requests first. Tap one to reply.')} actions={<Segmented className="hidden lg:inline-flex" value={view} onChange={(v) => router.get('/creator/bookings', { view: v }, { preserveState: true })} options={[{ value: 'board', label: <I n="table-columns" /> }, { value: 'list', label: <I n="list" /> }]} />} />
    {total === 0 ? <Empty icon="calendar-check" title={t('kb.none', 'No bookings yet')} text={t('kb.none_text', 'Complete your profile and share your link — requests show up here.')} action={<Button href="/creator/profile" icon="pen">{t('kb.finish_profile', 'Improve my profile')}</Button>} />
      : <>
      {/* Phone: tabs + cards (no sideways scrolling board) */}
      <div className="lg:hidden">
        <PillTabs className="mb-4" value={col} onChange={setCol} tabs={COLS.map(([c]) => ({ value: c, label: label[c], count: c === 'new' ? columns[c].length : null }))} />
        {columns[col].length === 0 ? <Empty icon={COLS.find(([c]) => c === col)![1]} title={t('kb.empty_col', 'Nothing here')} />
          : <div className="space-y-2.5">{columns[col].map((b: any) => <BookingCard key={b.id} b={b} href={`/creator/bookings/${b.id}`} viewer="creator" t={t} />)}</div>}
      </div>
      <div className="hidden lg:block">{view === 'list' ? <div className="card divide-y divide-line" style={{ padding: 0 }}>{COLS.flatMap(([c]) => columns[c]).map((b: any) => <Link key={b.id} href={`/creator/bookings/${b.id}`} className="flex items-center gap-4 p-4 hover:bg-surface2">
          <img src={b.other.avatar || '/images/avatar-placeholder.svg'} alt="" className="size-10 rounded-full object-cover" /><div className="flex-1 min-w-0"><div className="font-medium truncate">{b.title}</div><div className="text-xs text-muted">{b.other.name} · {b.at}</div></div><b className="tabular-nums">{rupees(b.amount)}</b><StateBadge s={b.state} /></Link>)}</div>
      : <div className="-mx-4 px-4 overflow-x-auto"><div className="grid grid-flow-col auto-cols-[minmax(260px,1fr)] gap-3 min-w-max lg:min-w-0">{COLS.map(([c, icon]) => <section key={c} className="rounded-lg bg-surface2/60 border border-line p-3 min-h-[200px]">
        <h2 className="flex items-center gap-2 px-1 mb-3 text-sm font-semibold"><I n={icon} className="text-muted" />{label[c]}<span className="ml-auto badge badge-muted">{columns[c].length}</span></h2>
        <div className="space-y-2">{columns[c].map((b: any) => <Item key={b.id} b={b} />)}</div></section>)}</div></div>}</div></>}
  </>;
}
