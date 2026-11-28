import { Button, Empty, PageHeader, Pagination, Title } from '@/Components/ui';
import { PillTabs } from '@/Components/app';
import { BookingCard } from '@/Components/bookingFlow';
import { useT } from '@/lib/i18n';

export default function Bookings({ tab, items, counts }: any) {
  const t = useT();
  const tabs = [['action', t('bk.action', 'Needs you'), counts.action], ['active', t('bk.active', 'Active')], ['completed', t('bk.completed', 'Completed')], ['closed', t('bk.closed', 'Cancelled')], ['all', t('bk.all', 'All')]]
    .map(([v, l, c]: any) => ({ value: v, label: l, count: c, href: `/app/bookings?tab=${v}` }));
  const empty: Record<string, string> = { action: t('bk.none_action', 'Nothing needs you right now.'), active: t('bk.none_active', 'No bookings in progress.'), completed: t('bk.none_done', 'Completed bookings show up here.'), closed: t('bk.none_closed', 'No cancelled bookings.'), all: t('bk.none', 'Nothing here') };
  return <div className="max-w-3xl mx-auto">
    <Title>{t('nav.bookings', 'Bookings')}</Title>
    <PageHeader title={t('nav.bookings', 'Bookings')} sub={t('bk.sub', 'Every request, payment and delivery in one place.')} actions={<Button href="/app/discover" icon="plus" className="hidden sm:inline-flex">{t('bk.new', 'New booking')}</Button>} />
    <PillTabs tabs={tabs} value={tab} className="mb-4" />
    {items.data.length === 0 ? <Empty icon="calendar-check" title={empty[tab] ?? empty.all} text={t('bk.none_text', 'Find a creator and send your first request — it takes 2 minutes.')} action={<Button href="/app/discover" icon="magnifying-glass">{t('home.find', 'Find creators')}</Button>} />
      : <div className="space-y-2.5">{items.data.map((b: any) => <BookingCard key={b.id} b={b} href={`/app/bookings/${b.id}`} viewer="brand" t={t} />)}</div>}
    <Pagination links={items.links} />
  </div>;
}
