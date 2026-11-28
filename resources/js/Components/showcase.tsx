import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { I, Modal, Stars } from './ui';
import { cx } from '@/lib/format';

/**
 * Kuyoto's own proof — reels, client reviews, case studies, client brands.
 * Content comes from Superadmin → Our work. Every card works on a 320px phone and on desktop.
 */
export type Work = { id: string; type: string; title?: string; url?: string | null; brand?: string; brand_logo?: string | null; brand_url?: string | null; creator?: string; creator_username?: string; creator_photo?: string | null;
  city?: string; category?: string; cover?: string | null; gallery?: string[]; reel?: string | null; embed?: string | null; platform?: string | null; quote?: string; person?: string; role?: string; person_photo?: string | null;
  rating?: number | null; metrics?: { label: string; value: string }[]; featured?: boolean; date?: string };

const PLATFORM: Record<string, [string, boolean]> = { instagram: ['instagram', true], youtube: ['youtube', true], link: ['link', false] };

/** Brand name shown as a neat word-mark when there is no logo file. */
export function BrandMark({ w, className, dark }: { w: Pick<Work, 'brand' | 'brand_logo'>; className?: string; dark?: boolean }) {
  if (w.brand_logo) return <img src={w.brand_logo} alt={w.brand || ''} loading="lazy" className={cx('object-contain', className)} />;
  return <span className={cx('inline-flex items-center gap-1.5 font-display font-extrabold tracking-tight truncate', dark ? 'text-white' : 'text-ink', className)} style={{ letterSpacing: '-.02em' }}>
    <span className="size-5 shrink-0 grid place-items-center rounded-[5px] bg-[#5BE584] text-[#06200F] text-[10px]">{(w.brand || '?').charAt(0).toUpperCase()}</span><span className="truncate">{w.brand}</span></span>;
}

export function ReelCard({ w, onPlay, className }: { w: Work; onPlay: (w: Work) => void; className?: string }) {
  const play = () => (w.embed ? onPlay(w) : w.reel ? window.open(w.reel, '_blank', 'noopener') : null);
  const [icon, brand] = PLATFORM[w.platform || 'link'] ?? PLATFORM.link;
  return <button type="button" onClick={play} className={cx('group relative block w-full aspect-[9/16] overflow-hidden rounded-lg border border-line bg-surface2 text-left', className)} aria-label={`${w.brand ?? ''} — ${w.title ?? 'reel'}`}>
    {w.cover ? <img src={w.cover} alt="" loading="lazy" className="absolute inset-0 size-full object-cover transition duration-700 group-hover:scale-[1.04]" />
      : w.creator_photo ? <img src={w.creator_photo} alt="" loading="lazy" className="absolute inset-0 size-full object-cover" /> : <div className="absolute inset-0 grid place-items-center text-4xl text-muted"><I n="clapperboard" /></div>}
    <div className="absolute inset-0 bg-gradient-to-t from-black/85 via-black/10 to-black/25" />
    <div className="absolute top-2.5 inset-x-2.5 flex items-start justify-between gap-2">
      <span className="inline-flex items-center h-7 max-w-[70%] rounded-full bg-white/95 px-2"><BrandMark w={w} className="h-4 max-w-[96px] text-[12px]" /></span>
      {(w.reel || w.embed) && <span className="size-7 shrink-0 grid place-items-center rounded-full bg-black/45 text-white text-xs backdrop-blur"><I n={icon} brand={brand} /></span>}
    </div>
    <span className="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 size-14 grid place-items-center rounded-full bg-white/90 text-[#0c110e] text-lg shadow-lg transition group-hover:scale-110"><I n="play" className="ml-0.5" /></span>
    <div className="absolute inset-x-3 bottom-3 text-white">
      {w.metrics?.[0] && <div className="mb-2 inline-flex items-baseline gap-1.5 rounded-md bg-[#5BE584] px-2 py-0.5 text-[#06200F]"><b className="font-display text-[15px] leading-none">{w.metrics[0].value}</b><span className="text-[10.5px] font-semibold">{w.metrics[0].label}</span></div>}
      {w.title && <div className="font-semibold text-[14px] leading-snug line-clamp-2">{w.title}</div>}
      <div className="mt-1 flex items-center gap-1.5 text-[12px] text-white/75 min-w-0">{w.creator_photo && <img src={w.creator_photo} alt="" className="size-5 rounded-full object-cover" />}<span className="truncate">{[w.creator, w.city].filter(Boolean).join(' · ')}</span></div>
    </div>
  </button>;
}

export function ReviewCard({ w, className }: { w: Work; className?: string }) {
  return <figure className={cx('card k-wedge p-5 flex flex-col gap-4 break-inside-avoid', className)}>
    <div className="flex items-center justify-between gap-3">{w.rating ? <Stars value={w.rating} /> : <I n="quote-left" className="text-2xl text-brand" />}{(w.brand_logo || w.brand) && <BrandMark w={w} className="h-6 max-w-[110px] text-sm" />}</div>
    <blockquote className="text-[15.5px] leading-relaxed text-ink/90">{w.quote}</blockquote>
    {w.embed && <ReelInline w={w} />}
    <figcaption className="flex items-center gap-3 mt-auto pt-1">
      {w.person_photo ? <img src={w.person_photo} alt="" loading="lazy" className="size-10 rounded-full object-cover" /> : <span className="size-10 grid place-items-center rounded-full bg-surface2 font-semibold text-muted">{(w.person || '?').charAt(0)}</span>}
      <span className="min-w-0"><span className="block font-semibold text-sm truncate">{w.person}</span><span className="block text-xs text-muted truncate">{[w.role, w.brand, w.city].filter(Boolean).join(' · ')}</span></span>
    </figcaption>
  </figure>;
}

function ReelInline({ w }: { w: Work }) {
  const [on, setOn] = useState(false);
  return on ? <div className="aspect-[9/16] max-h-[420px] w-full rounded-md overflow-hidden bg-black"><iframe src={w.embed!} className="size-full" allow="autoplay; encrypted-media" allowFullScreen title={w.title || 'Reel'} /></div>
    : <button type="button" onClick={() => setOn(true)} className="inline-flex items-center gap-2 text-sm font-semibold text-brandink"><I n="circle-play" />Watch their reel review</button>;
}

export function CaseCard({ w, className }: { w: Work; className?: string }) {
  const inner = <>
    <div className="relative aspect-[16/10] overflow-hidden bg-surface2">
      {w.cover ? <img src={w.cover} alt="" loading="lazy" className="size-full object-cover transition duration-700 group-hover:scale-[1.03]" /> : <div className="size-full grid place-items-center text-3xl text-muted"><I n="chart-line" /></div>}
      <span className="absolute left-3 top-3 inline-flex items-center h-8 rounded-full bg-white/95 px-2.5 shadow-sm"><BrandMark w={w} className="h-5 max-w-[120px] text-[13px]" /></span>
    </div>
    <div className="p-4 sm:p-5">
      <div className="text-xs text-muted">{[w.category, w.city, w.date].filter(Boolean).join(' · ')}</div>
      <h3 className="font-display text-lg font-bold leading-snug mt-1 line-clamp-2">{w.title}</h3>
      {w.metrics && w.metrics.length > 0 && <dl className="mt-3 grid grid-cols-2 gap-2">{w.metrics.slice(0, 2).map((m) => <div key={m.label} className="rounded-md bg-surface2/70 px-3 py-2"><dd className="font-display text-xl font-extrabold leading-none text-brandink">{m.value}</dd><dt className="text-[11.5px] text-muted mt-1">{m.label}</dt></div>)}</dl>}
      {w.url && <span className="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-brandink">Read the story<I n="arrow-right" className="text-xs transition group-hover:translate-x-0.5" /></span>}
    </div>
  </>;
  return w.url ? <Link href={w.url} className={cx('group card overflow-hidden block', className)} style={{ padding: 0 }}>{inner}</Link> : <div className={cx('group card overflow-hidden', className)} style={{ padding: 0 }}>{inner}</div>;
}

/** Client brand logos. Moving strip on phones (and desktop if asked), neat grid otherwise. */
export function BrandWall({ items, motion = true, title, className }: { items: Work[]; motion?: boolean; title?: string; className?: string }) {
  if (!items.length) return null;
  const Logo = ({ w }: { w: Work }) => {
    const el = <span className="h-14 px-5 shrink-0 grid place-items-center rounded-md border border-line bg-white grayscale-[.6] hover:grayscale-0 transition"><BrandMark w={w} className="h-7 max-w-[130px] text-[15px] !text-[#0e1510]" /></span>;
    return w.brand_url ? <a href={w.brand_url} target="_blank" rel="noopener nofollow" title={w.brand}>{el}</a> : el;
  };
  return <div className={className}>
    {title && <p className="k-label mb-4 justify-center w-full">{title}</p>}
    {motion && items.length > 4 ? <div className="mask-fade-x overflow-hidden"><div className="marquee-track flex w-max gap-3">{[...items, ...items].map((w, i) => <Logo key={i} w={w} />)}</div></div>
      : <div className="flex flex-wrap justify-center gap-3">{items.map((w) => <Logo key={w.id} w={w} />)}</div>}
  </div>;
}

/** Shared player for reel cards (Instagram / YouTube embeds). */
export function ReelPlayer({ w, onClose }: { w: Work | null; onClose: () => void }) {
  return <Modal open={!!w} onClose={onClose} title={w ? [w.brand, w.creator].filter(Boolean).join(' × ') || w.title : ''} size="md">
    {w?.embed && <div className="aspect-[9/16] max-h-[72vh] mx-auto"><iframe src={w.embed} className="size-full rounded-md" allow="autoplay; encrypted-media" allowFullScreen title={w.title || 'Reel'} /></div>}
    {w && (w.title || w.metrics?.length) && <div className="mt-3">{w.title && <p className="font-semibold">{w.title}</p>}
      {w.metrics && w.metrics.length > 0 && <div className="mt-2 flex flex-wrap gap-2">{w.metrics.map((m) => <span key={m.label} className="badge badge-brand">{m.value} {m.label}</span>)}</div>}</div>}
    {w?.reel && <a href={w.reel} target="_blank" rel="noopener nofollow" className="btn btn-link mt-3">Open on {w.platform === 'youtube' ? 'YouTube' : w.platform === 'instagram' ? 'Instagram' : 'the platform'}</a>}
  </Modal>;
}
