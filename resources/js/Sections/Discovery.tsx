import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import CreatorCard from '@/Components/CreatorCard';
import { I } from '@/Components/ui';
import { compact, cx } from '@/lib/format';
import { useT } from '@/lib/i18n';
import { CmsButton, Heading, S, Shell } from './shared';

const CAT_TONES = ['pop', 'brand', 'accent', 'info'];

export function CategoriesGrid({ s }: { s: S }) {
  const d = s.data;
  const t = useT();
  const items = d.items || [];
  const left = (s.settings?.align ?? 'center') !== 'center';
  return <Shell s={s}>
    <Heading d={d} s={s} action={left ? <CmsButton b={d.button} /> : undefined} />
    {d.layout === 'pills'
      ? <div className="flex sm:flex-wrap sm:justify-center gap-2.5 max-sm:overflow-x-auto max-sm:-mx-4 max-sm:px-4 max-sm:[scrollbar-width:none]">{items.map((c: any) => <Link key={c.slug} href={`/category/${c.slug}`} className="chip h-11 px-5 text-[15px]">{c.icon && <I n={c.icon} className="text-muted" />}{c.name}{d.show_count && c.count > 0 && <span className="text-muted text-xs">{compact(c.count)}</span>}</Link>)}</div>
      : <div style={{ ['--rail' as any]: '124px' }} className={cx('rail grid gap-3 sm:gap-4', d.layout === 'bento' ? 'grid-cols-2 md:grid-cols-4 md:auto-rows-[170px]' : 'grid-cols-2 md:grid-cols-4')}>
        {items.map((c: any, i: number) => {
          const big = d.layout === 'bento' && (i === 0 || i === 5);
          const tone = CAT_TONES[i % CAT_TONES.length];
          return <Link key={c.slug} href={`/category/${c.slug}`} className={cx('group relative overflow-hidden rounded-lg border border-line bg-surface', d.layout === 'bento' ? (big ? 'md:col-span-2 md:row-span-2 sm:min-h-[200px] max-sm:aspect-[3/4]' : 'sm:min-h-[170px] max-sm:aspect-[3/4]') : 'aspect-[3/4]')}>
            {c.image ? <img src={c.image} alt="" loading="lazy" className="absolute inset-0 size-full object-cover transition duration-700 group-hover:scale-105" />
              : <div className={`absolute inset-0 bg-${tone}/15`}><I n={c.icon || 'star'} className={`absolute -right-4 -bottom-6 text-[5.5rem] sm:text-[9rem] text-${tone}/25 rotate-[-12deg]`} /></div>}
            <div className="absolute inset-0 bg-gradient-to-t from-black/80 via-black/10 to-transparent" />
            <div className="absolute inset-x-3 bottom-3 sm:inset-x-4 sm:bottom-4 text-white">
              <div className={cx('font-display font-bold leading-tight', big ? 'text-base sm:text-3xl' : 'text-base sm:text-xl')}>{c.name}</div>
              {d.show_count && <div className="text-xs sm:text-sm text-white/75 mt-0.5 truncate">{c.count > 0 ? t('cat.count', ':n creators', { n: compact(c.count) }) : t('cat.new', 'Be the first creator')}</div>}
            </div>
            <span className="absolute top-3 right-3 size-9 grid place-items-center rounded-full bg-white/15 backdrop-blur text-white opacity-0 group-hover:opacity-100 transition"><I n="arrow-right" /></span>
          </Link>;
        })}
      </div>}
    {!left && d.button?.label && <div className="mt-5 sm:mt-8 sm:text-center"><CmsButton b={d.button} /></div>}
  </Shell>;
}

export function CreatorsSpotlight({ s }: { s: S }) {
  const d = s.data;
  const t = useT();
  const items = d.items || [];
  return <Shell s={s}>
    <Heading d={d} s={{ ...s, settings: { ...s.settings, align: s.settings?.align ?? 'left' } }} action={<CmsButton b={d.view_all} />} />
    {items.length === 0 ? <p className="text-center text-muted py-10">{t('spot.empty', 'Creators are joining — check back soon.')}</p>
      : d.layout === 'carousel'
        ? <div className="scroll-x gap-4 -mx-4 px-4 pb-2">{items.map((c: any) => <div key={c.id} className="snap-start shrink-0 w-[164px] sm:w-[40%] lg:w-[23%]"><CreatorCard c={c} showPrice={d.show_price} /></div>)}</div>
        : <div style={{ ['--rail' as any]: '164px' }} className="rail grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">{items.map((c: any) => <CreatorCard key={c.id} c={c} showPrice={d.show_price} />)}</div>}
  </Shell>;
}

export function SearchBand({ s }: { s: S }) {
  const d = s.data;
  const t = useT();
  const [q, setQ] = useState('');
  const go = (v: string) => router.visit('/creators', { data: { q: v } });
  return <Shell s={s}>
    <div className="mx-auto max-w-3xl text-center">
      <Heading d={d} s={s} className="!mb-6" />
      <form onSubmit={(e) => { e.preventDefault(); go(q); }} className="flex gap-2 rounded-full border border-linestrong bg-surface p-2 shadow-md focus-within:border-brand">
        <I n="magnifying-glass" className="ml-3 self-center text-muted" />
        <input value={q} onChange={(e) => setQ(e.target.value)} placeholder={t('search.placeholder', 'Try “food Varanasi” or “bridal makeup”')} className="flex-1 bg-transparent outline-none text-base min-w-0" aria-label="Search" />
        <button className="btn btn-primary">{t('search.go', 'Search')}</button>
      </form>
      {d.popular?.length > 0 && <div className="mt-5 flex flex-wrap justify-center gap-2">{d.popular.map((p: string) => <button key={p} onClick={() => go(p)} className="chip">{p}</button>)}</div>}
    </div>
  </Shell>;
}

export function CitiesMarquee({ s }: { s: S }) {
  const d = s.data;
  const items = d.items || [];
  if (!items.length) return null;
  const row = [...items, ...items];
  return <Shell s={s} bleed>
    <div className="container-k"><Heading d={d} s={s} /></div>
    <div className="mask-fade-x overflow-hidden">
      <div className="marquee-track flex w-max gap-3 py-1">
        {row.map((c: any, i: number) => <Link key={i} href={`/city/${c.slug}`} className="group flex items-center gap-3 rounded-full border border-line bg-surface pl-1.5 pr-4 h-11 sm:pl-2 sm:pr-5 sm:h-14 shrink-0 hover:border-brand">
          <span className="size-8 sm:size-10 grid place-items-center rounded-full bg-pop/15 text-pop"><I n="location-dot" /></span>
          <span className="font-display text-[15px] sm:text-lg font-semibold">{c.name}</span>{c.count > 0 && <span className="text-sm text-muted">{compact(c.count)}</span>}
        </Link>)}
      </div>
    </div>
  </Shell>;
}

export function WorkShowcase({ s }: { s: S }) {
  const d = s.data;
  const items = d.items || [];
  if (!items.length) return null;
  return <Shell s={s}>
    <Heading d={d} s={s} />
    <div className="scroll-x gap-4 -mx-4 px-4 pb-2">
      {items.map((w: any, i: number) => <a key={i} href={w.url} target="_blank" rel="noopener nofollow" className="group snap-start shrink-0 w-[44%] sm:w-[30%] lg:w-[19%]">
        <div className="relative aspect-[9/16] overflow-hidden rounded-lg border border-line bg-surface2">
          {w.thumbnail ? <img src={w.thumbnail} alt={w.caption || ''} loading="lazy" className="size-full object-cover transition duration-500 group-hover:scale-105" /> : <div className="size-full grid place-items-center text-4xl text-muted"><I n={w.type === 'video' ? 'youtube' : 'instagram'} brand /></div>}
          <div className="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent" />
          <span className="absolute top-3 left-3 size-9 grid place-items-center rounded-full bg-black/40 text-white backdrop-blur"><I n="play" /></span>
          {w.metric && <span className="absolute top-3 right-3 sticker bg-accent text-black text-xs">{w.metric}</span>}
          <div className="absolute inset-x-3 bottom-3 text-white"><div className="text-sm font-semibold truncate">{w.creator}</div>{w.caption && <div className="text-xs text-white/75 line-clamp-2 mt-0.5">{w.caption}</div>}</div>
        </div>
      </a>)}
    </div>
  </Shell>;
}
