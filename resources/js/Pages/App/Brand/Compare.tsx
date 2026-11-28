import { Link } from '@inertiajs/react';
import { Button, Empty, I, PageHeader, Title } from '@/Components/ui';
import { deliverableLabel, rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function Compare({ creators, max }: any) {
  const t = useT();
  if (creators.length < 2) return <><Title>{t('disc.compare', 'Compare')}</Title><Empty icon="scale-balanced" title={t('cmp.pick', 'Pick at least 2 creators')} text={t('cmp.pick_text', 'Tap “Compare” on creator cards in Discover (up to :n).', { n: max })} action={<Button href="/app/discover">{t('nav.discover', 'Discover')}</Button>} /></>;
  const deliverables = Array.from(new Set(creators.flatMap((c: any) => Object.keys(c.rates || {})))) as string[];
  const best = (vals: number[], low = false) => { const v = vals.filter((x) => x); return v.length ? (low ? Math.min(...v) : Math.max(...v)) : null; };
  const row = (label: string, render: (c: any) => any, bestVal?: any, pick?: (c: any) => number) => <tr><th className="text-left text-sm text-muted font-medium p-3 sticky left-0 bg-bg">{label}</th>
    {creators.map((c: any) => <td key={c.id} className={`p-3 text-sm ${bestVal != null && pick && pick(c) === bestVal ? 'text-brandink font-semibold' : ''}`}>{render(c)}</td>)}</tr>;
  return <>
    <Title>{t('disc.compare', 'Compare')}</Title>
    <PageHeader back="/app/discover" title={t('cmp.title', 'Compare creators')} />
    <div className="overflow-x-auto card" style={{ padding: 0 }}><table className="w-full min-w-[640px] [&_tr]:border-b [&_tr]:border-line">
      <thead><tr><th className="p-3 w-40" />{creators.map((c: any) => <th key={c.id} className="p-4 text-left align-top"><Link href={`/@${c.username}`} className="block"><img src={c.photo} alt="" className="size-20 rounded-lg object-cover" /><div className="font-display font-bold mt-2">{c.name} {c.verified && <I n="circle-check" className="text-brand text-sm" />}</div><div className="text-xs text-muted">{c.city}</div></Link></th>)}</tr></thead>
      <tbody>
        {row(t('card.from', 'From'), (c) => rupees(c.price), best(creators.map((c: any) => c.price), true), (c) => c.price)}
        {row(t('card.followers', 'Followers'), (c) => c.followers)}
        {row(t('cmp.engagement', 'Engagement'), (c) => c.engagement ? c.engagement + '%' : '—', best(creators.map((c: any) => c.engagement)), (c) => c.engagement)}
        {row(t('cmp.rating', 'Rating'), (c) => c.rating ? `${c.rating} / 5 (${c.reviews})` : '—', best(creators.map((c: any) => c.rating)), (c) => c.rating)}
        {row(t('cmp.response', 'Replies in'), (c) => c.response ? (c.response < 60 ? c.response + ' min' : Math.round(c.response / 60) + ' h') : '—', best(creators.map((c: any) => c.response), true), (c) => c.response)}
        {row(t('cmp.completion', 'On-time'), (c) => c.completion ? Math.round(c.completion) + '%' : '—', best(creators.map((c: any) => c.completion)), (c) => c.completion)}
        {row(t('cmp.trust', 'Trust score'), (c) => c.trust, best(creators.map((c: any) => c.trust)), (c) => c.trust)}
        {row(t('cmp.platforms', 'Platforms'), (c) => c.platforms.map((p: any) => `${p.platform} ${p.followers}`).join(', ') || '—')}
        {row(t('cmp.languages', 'Languages'), (c) => c.languages || '—')}
        {deliverables.map((d) => row(deliverableLabel(d), (c) => c.rates?.[d] ? rupees(c.rates[d]) : '—', best(creators.map((c: any) => c.rates?.[d] ?? 0), true), (c) => c.rates?.[d]))}
        <tr><th />{creators.map((c: any) => <td key={c.id} className="p-3"><Button href={`/@${c.username}`} size="sm">{t('cmp.book', 'Book')}</Button></td>)}</tr>
      </tbody></table></div>
  </>;
}
