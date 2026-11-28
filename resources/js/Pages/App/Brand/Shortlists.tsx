import { router } from '@inertiajs/react';
import { useState } from 'react';
import CreatorCard from '@/Components/CreatorCard';
import { Button, Empty, I, PageHeader, Tabs, Title } from '@/Components/ui';
import { confirm } from '@/lib/swal';
import { useT } from '@/lib/i18n';

export default function Shortlists({ lists }: any) {
  const t = useT();
  const [tab, setTab] = useState(String(lists[0]?.id ?? ''));
  const cur = lists.find((l: any) => String(l.id) === tab) ?? lists[0];
  const create = async () => { const name = await confirm(t('sl.new', 'New shortlist'), '', { input: 'text', placeholder: t('sl.name', 'e.g. Diwali campaign'), confirm: t('common.create', 'Create') }); if (name) router.post('/app/shortlists', { name }, { preserveScroll: true }); };
  return <>
    <Title>{t('nav.shortlists', 'Shortlists')}</Title>
    <PageHeader title={t('nav.shortlists', 'Shortlists')} sub={t('sl.sub', 'Save creators while you browse, then compare or book.')} actions={<Button variant="soft" icon="plus" onClick={create}>{t('sl.new', 'New shortlist')}</Button>} />
    {lists.length === 0 ? <Empty icon="heart" title={t('sl.empty', 'No saved creators yet')} text={t('sl.empty_text', 'Tap the heart on any creator card.')} action={<Button href="/app/discover">{t('nav.discover', 'Discover')}</Button>} /> : <>
      <Tabs value={tab} onChange={setTab} tabs={lists.map((l: any) => ({ value: String(l.id), label: l.name, count: l.items.length }))} className="mb-6" />
      {cur && (cur.items.length === 0 ? <Empty icon="heart" title={t('sl.list_empty', 'This list is empty')} />
        : <><div className="flex justify-end gap-2 mb-4"><Button size="sm" variant="outline" icon="scale-balanced" href={`/app/compare?ids=${cur.items.slice(0, 4).map((c: any) => c.id).join(',')}`} disabled={cur.items.length < 2}>{t('disc.compare', 'Compare')}</Button>
          <Button size="sm" variant="ghost" icon="trash" onClick={async () => (await confirm(t('sl.delete', 'Delete this list?'), '', { danger: true })) && router.delete(`/app/shortlists/${cur.id}`)}>{t('common.delete', 'Delete')}</Button></div>
          <div className="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3">{cur.items.map((c: any) => <div key={c.id}><CreatorCard c={c} saved />{cur.notes?.[c.id] && <p className="text-xs text-muted mt-1.5 px-1"><I n="note-sticky" /> {cur.notes[c.id]}</p>}</div>)}</div></>)}
    </>}
  </>;
}
