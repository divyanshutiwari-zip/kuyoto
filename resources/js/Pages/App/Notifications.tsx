import { Link, router } from '@inertiajs/react';
import { Button, Empty, I, PageHeader, Pagination, Title } from '@/Components/ui';
import { cx } from '@/lib/format';
import { useT } from '@/lib/i18n';

const ICON: any = { booking: 'calendar-check', chat: 'comments', payout: 'wallet', plan: 'gem', strike: 'triangle-exclamation', verification: 'shield-halved', campaign: 'bullhorn', support: 'life-ring', search: 'magnifying-glass', ads: 'rectangle-ad', sponsored: 'newspaper', appeal: 'scale-balanced', account: 'user' };

export default function Notifications({ items, area }: any) {
  const t = useT();
  const base = area === 'creator' ? '/creator' : '/app';
  return <>
    <Title>{t('nav.notifications', 'Notifications')}</Title>
    <PageHeader title={t('nav.notifications', 'Notifications')} actions={items.data.some((n: any) => !n.read) && <Button variant="soft" size="sm" icon="check-double" onClick={() => router.post(`${base}/notifications/read`, {}, { preserveScroll: true })}>{t('notify.read_all', 'Mark all read')}</Button>} />
    {items.data.length === 0 ? <Empty icon="bell" title={t('notify.empty', 'You’re all caught up')} />
      : <ul className="card divide-y divide-line overflow-hidden" style={{ padding: 0 }}>{items.data.map((n: any) => <li key={n.id}>
        <Link href={n.url || '#'} onClick={() => !n.read && router.post(`${base}/notifications/read`, { ids: [n.id] }, { preserveScroll: true, preserveState: true })} className={cx('flex gap-4 p-4 hover:bg-surface2', !n.read && 'bg-brand/[.05]')}>
          <span className="size-10 shrink-0 grid place-items-center rounded-full bg-surface2"><I n={ICON[n.event.split('.')[0]] ?? 'bell'} /></span>
          <div className="flex-1 min-w-0"><div className={cx(!n.read && 'font-semibold')}>{n.title}</div>{n.body && <div className="text-sm text-muted line-clamp-2">{n.body}</div>}<div className="text-xs text-muted mt-1">{n.at}</div></div>
          {!n.read && <span className="mt-2 size-2 rounded-full bg-brand" />}
        </Link></li>)}</ul>}
    <Pagination links={items.links} />
  </>;
}
