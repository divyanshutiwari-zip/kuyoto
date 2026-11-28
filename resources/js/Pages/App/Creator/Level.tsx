import { Card, I, PageHeader, Progress, Title } from '@/Components/ui';
import { cx } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function Level({ current, next, completed, rating, need_bookings, tiers, commission }: any) {
  const t = useT();
  const pct = next ? Math.min(100, Math.round((completed / Math.max(1, next.min_bookings)) * 100)) : 100;
  return <>
    <Title>{t('nav.level', 'My level')}</Title>
    <PageHeader title={t('nav.level', 'My level')} sub={t('level.sub', 'Finish bookings with good ratings to level up. Higher levels pay less commission.')} />
    <section className="relative overflow-hidden rounded-lg p-6 text-white mb-5" style={{ background: 'linear-gradient(135deg, rgb(12 17 14), rgb(22 78 46))' }}>
      <div className="text-sm text-white/70">{t('level.you_are', 'You are')}</div>
      <div className="font-display text-4xl font-extrabold mt-1"><I n="medal" className="text-amber-300" /> {current?.name ?? '—'}</div>
      <div className="mt-2 text-sm text-white/80">{t('level.commission', 'Your commission')}: <b>{commission}%</b> · {completed} {t('level.done', 'bookings done')} · {rating ? rating.toFixed(1) : '—'} <I n="star" className="text-accent text-xs" /></div>
      {next && <div className="mt-5"><div className="flex justify-between text-xs text-white/70 mb-1.5"><span>{t('level.next', 'Next')}: {next.name}</span><span>{need_bookings} {t('level.more', 'more bookings')}{next.min_rating > 0 && ` · ${next.min_rating}★+`}</span></div><Progress value={pct} /></div>}
    </section>
    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">{tiers.map((x: any) => <Card key={x.key} className={cx(x.key === current?.key && 'border-brand')}>
      <div className="flex items-center justify-between"><h2 className="font-display font-bold">{x.name}</h2>{x.key === current?.key && <span className="badge badge-brand">{t('level.now', 'You')}</span>}</div>
      <ul className="mt-3 space-y-1.5 text-sm text-muted"><li><I n="calendar-check" className="w-5" /> {x.min_bookings}+ {t('level.bookings', 'bookings')}</li><li><I n="star" className="w-5" /> {x.min_rating > 0 ? `${x.min_rating}+ ${t('level.rating', 'rating')}` : t('level.any_rating', 'Any rating')}</li>
        <li className={x.commission_discount > 0 ? 'text-brandink font-medium' : ''}><I n="percent" className="w-5" /> {x.commission_discount > 0 ? `−${x.commission_discount}% ${t('level.less', 'commission')}` : t('level.standard', 'Standard commission')}</li></ul></Card>)}</div>
  </>;
}
