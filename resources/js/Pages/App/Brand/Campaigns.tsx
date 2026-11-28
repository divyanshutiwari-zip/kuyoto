import { Link } from '@inertiajs/react';
import { StateBadge } from '@/Components/booking';
import { Button, Card, Empty, I, PageHeader, Title } from '@/Components/ui';
import { rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function Campaigns({ items, openEnabled }: any) {
  const t = useT();
  return <>
    <Title>{t('nav.campaigns', 'Campaigns')}</Title>
    <PageHeader title={t('nav.campaigns', 'Campaigns')} sub={openEnabled ? t('camp.sub_open', 'Write one brief, invite creators or let them apply.') : t('camp.sub', 'Write one brief and invite creators to it.')} actions={<Button href="/app/campaigns/new" icon="plus">{t('camp.new', 'New campaign')}</Button>} />
    {items.length === 0 ? <Empty icon="bullhorn" title={t('camp.none', 'No campaigns yet')} text={t('camp.none_text', 'Great for festive launches, store openings and multi-creator pushes.')} action={<Button href="/app/campaigns/new">{t('camp.create', 'Create a campaign')}</Button>} />
      : <div className="grid gap-3 md:grid-cols-2">{items.map((c: any) => <Link key={c.id} href={`/app/campaigns/${c.id}`}><Card className="hover:border-linestrong h-full">
        <div className="flex justify-between gap-3"><h2 className="font-display text-lg font-bold">{c.title}</h2><StateBadge s={c.status} /></div>
        <div className="text-sm text-muted mt-1 flex flex-wrap gap-x-4 gap-y-1"><span><I n={c.type === 'open' ? 'door-open' : 'envelope'} /> {c.type === 'open' ? t('camp.open', 'Open to applications') : t('camp.invite', 'Invite only')}</span>{c.city && <span><I n="location-dot" /> {c.city}</span>}{c.budget[1] > 0 && <span>{rupees(c.budget[0])}–{rupees(c.budget[1])}</span>}</div>
        <div className="mt-4 text-sm"><b>{c.applications}</b> {t('camp.creators', 'creators')}</div>
      </Card></Link>)}</div>}
  </>;
}
