import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { Empty, Pagination, Title } from '@/Components/ui';
import { PillTabs } from '@/Components/app';
import { BrandWall, CaseCard, ReelCard, ReelPlayer, ReviewCard, Work } from '@/Components/showcase';
import { useT } from '@/lib/i18n';

/** /work — Kuyoto's own portfolio: reels, case studies, client reviews and photos, with client brands on top. */
export default function WorkIndex({ items, type, counts, brands, head }: any) {
  const t = useT();
  const [play, setPlay] = useState<Work | null>(null);
  const list: Work[] = items.data;
  const total = (Object.values(counts || {}) as any[]).reduce((a: number, b: any) => a + Number(b), 0) - Number(counts?.brand ?? 0);
  const tabs = [['', t('work.all', 'All'), total], ['reel', t('work.reels', 'Reels'), counts?.reel], ['case_study', t('work.cases', 'Case studies'), counts?.case_study], ['review', t('work.reviews', 'Reviews'), counts?.review], ['photo', t('work.photos', 'Photos'), counts?.photo]]
    .filter(([v, , c]) => v === '' || Number(c) > 0).map(([v, l]) => ({ value: v as string, label: l as string, href: v ? `/work?type=${v}` : '/work' }));
  const reels = list.filter((w) => w.type === 'reel'); const cases = list.filter((w) => w.type === 'case_study');
  const reviews = list.filter((w) => w.type === 'review'); const photos = list.filter((w) => w.type === 'photo');

  return <div className="pb-16">
    <Title />
    <section className="k-hero grain relative text-white" style={{ background: 'radial-gradient(120% 90% at 0% 0%, rgb(20 74 44) 0%, rgb(12 17 14) 60%), rgb(12 17 14)' }}>
      <div className="container-k pt-10 pb-10 sm:pt-16 sm:pb-14">
        <p className="text-[11px] font-bold uppercase tracking-[.16em] text-[#5BE584]">{t('work.eyebrow', 'Our work')}</p>
        <h1 className="mt-3 font-display text-[clamp(2rem,6vw,4.2rem)] font-extrabold leading-[.95] max-w-[18ch]" style={{ letterSpacing: '-.045em' }}>{head.title}</h1>
        {head.subtitle && <p className="mt-4 text-white/75 text-[15px] sm:text-lg max-w-[60ch]">{head.subtitle}</p>}
        <div className="mt-6 flex flex-wrap gap-2"><Link href="/creators" className="btn btn-primary">{t('work.cta_brand', 'Book a creator')}</Link><Link href="/creator/register" className="btn border border-white/30 text-white hover:border-white">{t('work.cta_creator', 'Join as creator')}</Link></div>
      </div>
    </section>
    {brands.length > 0 && <div className="container-k -mt-7 relative z-10"><div className="card p-4 sm:p-5"><BrandWall items={brands} title={t('work.brands', 'Brands that booked through Kuyoto')} /></div></div>}

    <div className="container-k mt-8 sm:mt-10">
      <PillTabs tabs={tabs} value={type ?? ''} className="mb-6" />
      {list.length === 0 ? <Empty icon="clapperboard" title={t('work.empty', 'Our work will show up here soon')} text={t('work.empty_t', 'We are adding reels, case studies and reviews from our first collabs.')} />
        : <div className="space-y-12">
          {reels.length > 0 && <section>{!type && <h2 className="font-display text-2xl font-bold mb-4">{t('work.reels_h', 'Reels from our collabs')}</h2>}
            <div className="grid grid-cols-2 min-[560px]:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">{reels.map((w) => <ReelCard key={w.id} w={w} onPlay={setPlay} />)}</div></section>}
          {cases.length > 0 && <section>{!type && <h2 className="font-display text-2xl font-bold mb-4">{t('work.cases_h', 'Case studies')}</h2>}
            <div className="grid gap-4 sm:gap-5 md:grid-cols-2 lg:grid-cols-3">{cases.map((w) => <CaseCard key={w.id} w={w} />)}</div></section>}
          {reviews.length > 0 && <section>{!type && <h2 className="font-display text-2xl font-bold mb-4">{t('work.reviews_h', 'What clients say')}</h2>}
            <div className="md:columns-2 lg:columns-3 gap-4 space-y-4">{reviews.map((w) => <ReviewCard key={w.id} w={w} />)}</div></section>}
          {photos.length > 0 && <section>{!type && <h2 className="font-display text-2xl font-bold mb-4">{t('work.photos_h', 'From the shoots')}</h2>}
            <div className="columns-2 md:columns-3 lg:columns-4 gap-3 space-y-3">{photos.map((w) => <figure key={w.id} className="break-inside-avoid overflow-hidden rounded-lg border border-line bg-surface">
              {w.cover && <img src={w.cover} alt={w.title || w.brand || ''} loading="lazy" className="w-full h-auto" />}
              {(w.title || w.brand) && <figcaption className="px-3 py-2 text-xs text-muted">{[w.brand, w.title].filter(Boolean).join(' — ')}</figcaption>}</figure>)}</div></section>}
        </div>}
      <Pagination links={items.links} />
    </div>
    <ReelPlayer w={play} onClose={() => setPlay(null)} />
  </div>;
}
