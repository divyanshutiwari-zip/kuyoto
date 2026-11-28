import { Link, router } from '@inertiajs/react';
import { Avatar, Badge, Button, Card, Empty, PageHeader, Title } from '@/Components/ui';
import { rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function Retainers({ items }: any) {
  const t = useT();
  const set = (id: string, status: string) => router.post(`/app/retainers/${id}/status`, { status }, { preserveScroll: true });
  const tone = (s: string) => ({ active: 'brand', paused: 'accent', cancelled: 'danger', finished: 'muted' } as any)[s] ?? 'muted';
  return <>
    <Title>{t('nav.retainers', 'Monthly packages')}</Title>
    <PageHeader title={t('nav.retainers', 'Monthly packages')} sub={t('ret.sub', 'A creator posts for you every month. A new booking opens automatically; you pay each month after they accept.')} actions={<Button href="/app/discover" icon="magnifying-glass" variant="soft">{t('ret.find', 'Find creators')}</Button>} />
    {items.length === 0 ? <Empty icon="rotate" title={t('ret.none', 'No monthly packages yet')} text={t('ret.none_text', 'Open a creator profile and pick a package marked “Every month”.')} />
      : <div className="grid gap-3 md:grid-cols-2">{items.map((x: any) => <Card key={x.id}>
        <div className="flex items-center gap-3"><Avatar src={x.creator.avatar} name={x.creator.name} size={44} /><div className="min-w-0 flex-1"><Link href={`/@${x.creator.username}`} className="font-semibold truncate block">{x.creator.name}</Link><div className="text-sm text-muted truncate">{x.package}</div></div><Badge tone={tone(x.status)}>{t('ret.st_' + x.status, x.status)}</Badge></div>
        <dl className="mt-4 grid grid-cols-3 gap-2 text-sm"><div><dt className="text-muted text-xs">{t('ret.price', 'Per month')}</dt><dd className="font-semibold tabular-nums">{rupees(x.price)}</dd></div><div><dt className="text-muted text-xs">{t('ret.done', 'Months')}</dt><dd className="font-semibold tabular-nums">{x.done}{x.total ? ` / ${x.total}` : ''}</dd></div><div><dt className="text-muted text-xs">{t('ret.next', 'Next')}</dt><dd className="font-semibold">{x.next ?? '—'}</dd></div></dl>
        {['active', 'paused'].includes(x.status) && <div className="mt-4 flex gap-2">{x.status === 'active' ? <Button size="sm" variant="soft" onClick={() => set(x.id, 'paused')}>{t('ret.pause', 'Pause')}</Button> : <Button size="sm" onClick={() => set(x.id, 'active')}>{t('ret.resume', 'Resume')}</Button>}
          <Button size="sm" variant="ghost" className="text-danger" onClick={() => set(x.id, 'cancelled')}>{t('ret.cancel', 'Stop')}</Button></div>}
      </Card>)}</div>}
  </>;
}
