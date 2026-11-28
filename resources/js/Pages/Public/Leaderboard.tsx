import { Link, router } from '@inertiajs/react';
import { Empty, I, Segmented, Select, Title, Medal } from '@/Components/ui';
import { cx } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function Leaderboard({ rows, days, city, cities }: any) {
  const t = useT();
  const go = (p: any) => router.get('/leaderboard', { days, city: city?.slug, ...p }, { preserveScroll: true });
  return <div className="container-k py-10 sm:py-14 max-w-3xl">
    <Title>{t('leaderboard.title', 'Top creators')}</Title>
    <span className="sticker"><I n="trophy" /> {t('leaderboard.badge', 'Leaderboard')}</span>
    <h1 className="h-display text-[clamp(2rem,7vw,3.5rem)] mt-4">{t('leaderboard.title', 'Top creators')}{city && <><br />{city.name}</>}</h1>
    <p className="text-muted mt-2">{t('leaderboard.sub', 'Ranked by completed collabs on Kuyoto.')}</p>
    <div className="mt-6 flex flex-wrap gap-3 items-center">
      <Segmented value={String(days)} onChange={(v: string) => go({ days: v })} options={[{ value: '7', label: t('leaderboard.d7', 'This week') }, { value: '30', label: t('leaderboard.d30', '30 days') }, { value: '90', label: t('leaderboard.d90', '90 days') }]} />
      <Select className="w-auto min-w-40" value={city?.slug ?? ''} onChange={(e: any) => go({ city: e.target.value || undefined })} placeholder={t('leaderboard.all_india', 'All India')} options={cities.map((c: any) => ({ value: c.slug, label: c.name }))} />
    </div>
    {rows.length === 0 ? <Empty className="mt-8" icon="trophy" title={t('leaderboard.none', 'No completed collabs in this period yet')} />
      : <ol className="mt-8 space-y-2">{rows.map((r: any) => <li key={r.id}><Link href={`/@${r.username}`} className={cx('card p-3 sm:p-4 flex items-center gap-3 sm:gap-4 hover:border-brand transition', r.rank <= 3 && 'border-accent/50')}>
        <span className={cx('w-9 shrink-0 text-center font-display text-xl font-extrabold tabular-nums', r.rank === 1 ? 'text-accent' : 'text-muted')}>{r.rank <= 3 ? <Medal rank={r.rank} /> : r.rank}</span>
        <img src={r.photo} alt="" className="size-12 rounded-2xl object-cover shrink-0" />
        <span className="min-w-0 flex-1"><span className="block font-semibold truncate">{r.name} {r.verified && <I n="circle-check" className="text-brand text-sm" />}</span><span className="block text-xs text-muted truncate">{[r.city, r.categories?.[0]?.name].filter(Boolean).join(' · ')}</span></span>
        <span className="text-right shrink-0"><b className="block tabular-nums">{r.done}</b><span className="text-[11px] text-muted">{t('leaderboard.collabs', 'collabs')}</span></span></Link></li>)}</ol>}
  </div>;
}
