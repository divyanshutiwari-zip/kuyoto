import { router } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { CityPicker } from '@/Components/forms';
import { I, Select } from '@/Components/ui';
import { cx } from '@/lib/format';
import { useT } from '@/lib/i18n';
import { CmsButton, Heading, S, Shell } from './shared';

/** Signature hero: a living wall of real creator faces drifting behind the wordmark. */
export function HeroFacewall({ s }: { s: S }) {
  const d = s.data;
  const t = useT();
  const cols = Math.max(4, Math.min(12, Number(d.columns) || 9));
  const wall = (d.wall?.length ? d.wall : []) as { src: string; alt: string }[];
  const columns = useMemo(() => Array.from({ length: cols }, (_, c) => {
    const list = wall.length ? Array.from({ length: 6 }, (_, k) => wall[(c * 5 + k * 3) % wall.length]) : [];
    return [...list, ...list];
  }), [wall, cols]);
  const [city, setCity] = useState<string | null>(null);
  const [cat, setCat] = useState('');
  const search = (e: any) => { e.preventDefault(); router.visit('/creators', { data: Object.fromEntries(Object.entries({ city, category: cat }).filter(([, v]) => v)) }); };
  return <section data-section="hero_facewall" className={cx('relative isolate overflow-hidden -mt-16 pt-16 sm:min-h-[100svh] flex flex-col grain', s.hidden && 'opacity-40')}>
    <div aria-hidden className="absolute inset-0 -z-10 grid gap-2 sm:gap-3 px-1 [grid-template-columns:repeat(var(--wm),minmax(0,1fr))] sm:[grid-template-columns:repeat(var(--ws),minmax(0,1fr))] lg:[grid-template-columns:repeat(var(--wl),minmax(0,1fr))]"
      style={{ ['--wm' as any]: Math.min(cols, 4), ['--ws' as any]: Math.min(cols, 7), ['--wl' as any]: cols }}>
      {columns.map((col, c) => <div key={c} className={cx('flex flex-col gap-2 sm:gap-3', d.motion && 'wall-col', c >= 4 && 'hidden sm:flex', c >= 7 && 'sm:hidden lg:flex')} style={{ marginTop: (c % 3) * -40, animationDelay: `${(c % 4) * -3}s` }}>
        {col.map((f, k) => <div key={k} className="aspect-[3/4] rounded-md overflow-hidden bg-surface2">
          <img src={f.src} alt="" loading={k < 3 ? 'eager' : 'lazy'} decoding="async" onError={(e) => { (e.currentTarget as HTMLImageElement).style.visibility = 'hidden'; }} className={cx('size-full object-cover', d.grayscale && 'grayscale')} style={{ filter: d.blur ? `blur(${d.blur}px)${d.grayscale ? ' grayscale(1)' : ''}` : undefined }} />
        </div>)}
      </div>)}
    </div>
    <div aria-hidden className="absolute inset-0 -z-10" style={{ background: `linear-gradient(180deg, rgb(var(--bg) / ${(d.overlay ?? 72) / 100 + 0.1}) 0%, rgb(var(--bg) / ${(d.overlay ?? 72) / 100}) 45%, rgb(var(--bg)) 96%)` }} />

    <div className="container-k flex-1 flex flex-col items-center justify-center text-center pt-10 pb-8 sm:py-16">
      {d.badge && <span className="pop-in sticker bg-brand text-onbrand mb-5 sm:mb-7 text-xs sm:text-[13px]"><I n="location-dot" />{d.badge}</span>}
      {d.use_logo
        ? <img src="/brand/kuyoto-logo-dark-bg.svg" alt={d.title || 'Kuyoto'} className="h-24 sm:h-36 w-auto" />
        : <h1 className="h-display text-[clamp(3.6rem,19vw,13.5rem)] text-ink drop-shadow-[0_6px_40px_rgb(0_0_0/.45)]">{d.title}</h1>}
      {d.tagline && <p className="mt-3 sm:mt-5 font-display text-sm sm:text-2xl font-semibold text-ink/90" style={{ letterSpacing: '.28em', marginRight: '-.28em' }}>{d.tagline}</p>}
      {d.subtitle && <p className="lede mx-auto mt-3 sm:mt-5 text-ink/75">{d.subtitle}</p>}
      {d.show_search && <a href="/creators" onClick={(e) => { e.preventDefault(); router.visit('/creators'); }} className="sm:hidden mt-6 w-full flex items-center gap-3 h-[52px] rounded-full border border-linestrong bg-bg/85 backdrop-blur-xl pl-4 pr-1.5 text-left shadow-lg">
        <I n="magnifying-glass" className="text-muted" /><span className="flex-1 min-w-0 truncate text-[15px] text-muted">{t('hero.search_ph', 'Search city or category')}</span>
        <span className="size-10 grid place-items-center rounded-full bg-brand text-onbrand"><I n="arrow-right" /></span></a>}
      <div className="mt-4 sm:mt-8 grid grid-cols-2 sm:flex sm:flex-row gap-2.5 sm:gap-3 w-full sm:w-auto">
        <CmsButton b={d.primary_button} size="lg" className="w-full sm:w-auto sm:min-w-[200px] max-sm:!h-11 max-sm:!px-2 max-sm:!text-sm" />
        <CmsButton b={d.secondary_button} size="lg" className="w-full sm:w-auto sm:min-w-[200px] backdrop-blur-sm max-sm:!h-11 max-sm:!px-2 max-sm:!text-sm" />
      </div>
      {d.show_search && <form onSubmit={search} className="hidden sm:flex mt-10 w-full max-w-2xl rounded-full border border-line bg-bg/80 backdrop-blur-xl p-2 flex-row gap-2 shadow-lg">
        <CityPicker value={city} slug label="" onChange={(v) => setCity(v)} placeholder={d.search_city} className="flex-1 [&_.input]:border-0 [&_.input]:bg-transparent [&_.input]:rounded-full" allowSuggest={false} />
        <div className="hidden sm:block w-px bg-line my-2" />
        <Select value={cat} onChange={(e: any) => setCat(e.target.value)} placeholder={d.search_category} options={(d.categories || []).map((c: any) => ({ value: c.slug, label: c.name }))} className="sm:w-52 border-0 bg-transparent rounded-full" />
        <button className="btn btn-primary h-11 sm:px-6"><I n="magnifying-glass" />{d.search_button}</button>
      </form>}
    </div>

    {d.show_counters && d.counters?.length > 0 && <div className="relative border-t border-line/60 bg-bg/70 backdrop-blur-md">
      <dl className="container-k grid grid-cols-3 divide-x divide-line/60">
        {d.counters.map((c: any, i: number) => <div key={i} className="py-3.5 sm:py-6 px-1 text-center flex flex-col-reverse"><dt className="text-[11px] sm:text-sm text-muted leading-tight">{c.label}</dt><dd className="font-display text-xl sm:text-4xl font-bold tabular-nums">{c.value}</dd></div>)}
      </dl>
    </div>}
  </section>;
}

export function HeroSplit({ s }: { s: S }) {
  const d = s.data;
  return <Shell s={s} className="overflow-hidden">
    <div className="grid lg:grid-cols-[1.1fr_1fr] gap-12 items-center">
      <div>
        {d.eyebrow && <p className="inline-flex items-center gap-2 text-sm font-medium text-muted mb-4"><span className="size-1.5 rounded-full bg-pop" />{d.eyebrow}</p>}
        <h1 className="font-display font-extrabold text-[clamp(2.6rem,6vw,4.75rem)] leading-[.95]" style={{ letterSpacing: '-.045em' }}>{d.title}{d.highlight && <><br />{d.highlight}</>}</h1>
        {d.subtitle && <p className="lede mt-5">{d.subtitle}</p>}
        {d.points?.length > 0 && <ul className="mt-6 space-y-2.5">{d.points.map((p: string, i: number) => <li key={i} className="flex gap-3"><span className="mt-1 size-5 grid place-items-center rounded-full bg-brand text-onbrand text-[10px]"><I n="check" /></span>{p}</li>)}</ul>}
        <div className="mt-8 flex flex-wrap gap-3"><CmsButton b={d.primary_button} size="lg" /><CmsButton b={d.secondary_button} size="lg" /></div>
      </div>
      <div className="relative">
        {d.show_creator_stack && d.stack?.length
          ? <div className="relative h-[420px] sm:h-[500px]">{d.stack.slice(0, 5).map((f: any, i: number) =>
              <img key={i} src={f.src} alt="" className="absolute w-[46%] aspect-[3/4] object-cover rounded-lg border-4 border-bg shadow-lg" style={{ left: `${[2, 50, 26, 0, 52][i]}%`, top: `${[4, 0, 34, 52, 56][i]}%`, transform: `rotate(${[-6, 5, -2, 4, -5][i]}deg)`, zIndex: [1, 2, 4, 3, 5][i] }} />)}
              <span className="absolute right-2 bottom-6 z-10 sticker bg-accent text-black">{d.sticker || '₹500+'}</span></div>
          : d.image ? <img src={d.image} alt={d.image_alt || ''} className="w-full rounded-xl border border-line" /> : null}
      </div>
    </div>
  </Shell>;
}
