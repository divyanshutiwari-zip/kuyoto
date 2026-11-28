import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import type { CreatorCard as C } from '@/lib/types';
import { cx, rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';
import { api } from '@/lib/http';
import { toast } from '@/lib/swal';
import { I } from './ui';

const BADGE_ICON: Record<string, string> = { verified: 'circle-check', top_rated: 'star', fast_responder: 'bolt', new_rising: 'seedling' };

/**
 * The creator "ticket": face photo up top, perforated stub at the bottom with city + price.
 * Handles/contact never appear here (privacy rule), only platform-agnostic follower range.
 */
export default function CreatorCard({ c, showPrice = true, saved, compare, onCompare, className, dense }: { c: C; dense?: boolean; showPrice?: boolean; saved?: boolean; compare?: boolean; onCompare?: (id: string) => void; className?: string }) {
  const t = useT();
  const { auth } = usePage().props as any;
  const [on, setOn] = useState(!!saved);
  // Ticket notches sit exactly on the perforation line, whatever the card width (phones, tablets, desktop).
  const photo = useRef<HTMLDivElement>(null);
  const [notch, setNotch] = useState<string>('68%');
  useEffect(() => {
    const el = photo.current; if (!el || typeof ResizeObserver === 'undefined') return;
    const ro = new ResizeObserver(() => setNotch(`${el.offsetHeight + 12}px`)); ro.observe(el); return () => ro.disconnect();
  }, []);
  const heart = async (e: any) => {
    e.preventDefault(); e.stopPropagation();
    if (!auth?.brand) { router.visit('/login'); return; }
    try { const r = await api('/app/shortlists/toggle', { body: { creator: c.id } }); setOn(r.on); toast(r.on ? t('shortlist.added', 'Saved to shortlist') : t('shortlist.removed', 'Removed'), 'success'); }
    catch (er: any) { toast(er.message, 'error'); }
  };
  return (
    <Link href={`/@${c.username}`} className={cx('@container group block ticket bg-surface border border-line rounded-lg overflow-hidden transition hover:-translate-y-0.5 hover:border-linestrong focus-visible:-translate-y-0.5', className)} style={{ ['--notch-y' as any]: notch }}>
      <div ref={photo} className="relative aspect-[4/4.4] overflow-hidden bg-surface2">
        {c.photo ? <img src={c.photo} alt={c.name} loading="lazy" className="size-full object-cover transition duration-500 group-hover:scale-[1.04]" /> : <div className="size-full grid place-items-center text-4xl text-muted"><I n="user" /></div>}
        <div className="absolute inset-x-0 bottom-0 h-1/2 bg-gradient-to-t from-black/75 to-transparent" />
        {c.featured && <span className="absolute left-2.5 top-2.5 sticker bg-accent text-black text-[11px] !px-2 !py-0.5">{t('card.featured', 'Featured')}</span>}
        <button onClick={heart} aria-label={t('card.save', 'Save')} className={cx('absolute right-2.5 top-2.5 size-8 sm:size-9 grid place-items-center rounded-full backdrop-blur-md transition', on ? 'bg-pop text-white' : 'bg-black/35 text-white hover:bg-black/55')}>
          <I n="heart" solid={on} />
        </button>
        {compare !== undefined && <button onClick={(e) => { e.preventDefault(); e.stopPropagation(); onCompare?.(c.id); }} aria-label={t('card.compare', 'Compare')} title={t('card.compare', 'Compare')} className={cx('absolute right-2.5 top-12 sm:top-[3.25rem] size-8 sm:size-9 grid place-items-center rounded-full text-xs backdrop-blur-md transition', compare ? 'bg-brand text-onbrand' : 'bg-black/35 text-white hover:bg-black/55')}>
          <I n={compare ? 'check' : 'code-compare'} /></button>}
        <div className="absolute left-3 right-3 sm:left-4 sm:right-4 bottom-3 text-white">
          <div className={cx('flex items-center gap-1.5 font-display font-bold leading-tight', dense ? 'text-[15px]' : 'text-[15px] @[220px]:text-lg')}>
            <span className="truncate">{c.name}</span>{c.verified && <I n="circle-check" className="text-brand text-sm shrink-0" />}
          </div>
          <div className="text-xs sm:text-[13px] text-white/80 flex items-center gap-1.5 mt-0.5 truncate">
            {c.categories?.[0]?.name}{c.categories?.[0] && <span className="opacity-50">/</span>}<span>{c.followers} {t('card.followers', 'followers')}</span>
          </div>
        </div>
      </div>
      <div className="px-3 @[220px]:px-4 pt-3 pb-3 @[220px]:pb-3.5">
        <div className="perf -mx-4 mb-2.5" />
        {/* Row 1: place + distance (never shares a line with the rating, so nothing overlaps on small phones) */}
        <div className="flex items-center gap-1.5 min-w-0 text-[13px] text-muted">
          <I n="location-dot" className="text-pop text-[11px] shrink-0" /><span className="truncate">{c.city ?? 'India'}</span>
          {(c as any).km != null && <span className="shrink-0 text-[11px] font-semibold text-ink/70 bg-surface2 rounded-full px-1.5 py-px">{(c as any).km < 1 ? t('card.here', 'nearby') : `${Math.round((c as any).km)} km`}</span>}
        </div>
        {/* Row 2: price + rating */}
        <div className="flex items-end justify-between gap-2 mt-2">
          {showPrice && c.price ? <div className="min-w-0"><div className="text-[11px] text-muted leading-none">{t('card.from', 'from')}</div><div className={cx('font-display font-bold leading-tight tabular-nums', dense ? 'text-[17px]' : 'text-lg @[220px]:text-xl')}>{rupees(c.price)}</div></div> : <span />}
          {c.rating > 0 ? <span className="shrink-0 inline-flex items-center gap-1 text-[13px] font-semibold tabular-nums"><I n="star" className="text-accent text-[11px]" />{c.rating.toFixed(1)}<span className="text-muted font-normal text-[11px]">({c.reviews})</span></span>
            : <span className="shrink-0 text-[11px] font-semibold text-brandink">{t('card.new', 'New')}</span>}
        </div>
        {((c as any).value === 'great' || (c.badges?.filter((b) => b !== 'verified').length ?? 0) > 0) && <div className="flex items-center gap-1.5 mt-2.5 min-w-0">
          {(c as any).value === 'great' && <span className="inline-flex items-center gap-1 whitespace-nowrap rounded-[5px] bg-brand/12 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-brandink"><I n="tag" className="text-[9px]" />{t('card.value_short', 'Great value')}</span>}
          <span className="ml-auto hidden @[200px]:flex gap-1">{c.badges?.filter((b) => b !== 'verified').slice(0, dense ? 1 : 2).map((b) => <span key={b} title={t('badges.' + b, b)} className="size-6 grid place-items-center rounded-full bg-surface2 text-[10px] text-muted"><I n={BADGE_ICON[b] ?? 'award'} /></span>)}</span>
        </div>}
      </div>
    </Link>
  );
}

export const CreatorGrid = ({ items, className, ...p }: { items: C[]; className?: string; [k: string]: any }) =>
  <div className={cx('grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4', className)}>{items.map((c) => <CreatorCard key={c.id} c={c} {...p} saved={p.savedIds?.includes(c.id)} compare={p.compareIds ? p.compareIds.includes(c.id) : undefined} />)}</div>;
