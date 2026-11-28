import { useEffect, useRef, useState } from 'react';
import { I, Segmented } from '@/Components/ui';
import { cx } from '@/lib/format';
import { CmsButton, Heading, Ico, S, Shell, toneBg } from './shared';

function CountUp({ value }: { value: string }) {
  const n = parseFloat(String(value).replace(/[^\d.]/g, ''));
  const [v, setV] = useState(isNaN(n) ? value : '0');
  const ref = useRef<HTMLSpanElement>(null);
  useEffect(() => {
    if (isNaN(n) || !ref.current) return;
    const io = new IntersectionObserver(([e]) => {
      if (!e.isIntersecting) return; io.disconnect();
      const start = performance.now();
      const tick = (t: number) => { const p = Math.min(1, (t - start) / 1100); setV(String(Math.round(n * (1 - Math.pow(1 - p, 3))))); if (p < 1) requestAnimationFrame(tick); };
      requestAnimationFrame(tick);
    }, { threshold: .4 });
    io.observe(ref.current); return () => io.disconnect();
  }, [n]);
  return <span ref={ref}>{v}</span>;
}

export function StatsBand({ s }: { s: S }) {
  const items = s.data.items || [];
  return <Shell s={s}>
    <dl className="grid grid-cols-2 lg:grid-cols-4 gap-px overflow-hidden rounded-lg border border-line bg-line">
      {items.map((x: any, i: number) => <div key={i} className="bg-bg p-4 sm:p-8">
        <dd className="font-display text-[1.75rem] sm:text-6xl font-extrabold tabular-nums tracking-tight whitespace-nowrap"><CountUp value={x.value} /><span className="text-muted">{x.suffix}</span></dd>
        <dt className="mt-1 sm:mt-2 text-muted max-sm:text-sm">{x.label}</dt>
      </div>)}
    </dl>
  </Shell>;
}

export function BentoFeatures({ s }: { s: S }) {
  const d = s.data;
  const span: any = { s: '', w: 'md:col-span-2', t: 'md:row-span-2', l: 'md:col-span-2 md:row-span-2' };
  return <Shell s={s}>
    <Heading d={d} s={s} />
    <div style={{ ['--rail' as any]: '66%' }} className="rail grid grid-cols-1 md:grid-cols-4 md:auto-rows-[200px] gap-3 sm:gap-4">
      {(d.items || []).map((x: any, i: number) => <div key={i} className={cx('relative overflow-hidden rounded-lg p-4 sm:p-6 flex flex-col max-sm:min-h-[168px]', toneBg(x.tone), span[x.size] ?? '')}>
        {x.image && <img src={x.image} alt="" loading="lazy" className="absolute inset-0 size-full object-cover opacity-30" />}
        <span className={cx('relative size-11 grid place-items-center rounded-2xl text-lg', x.tone === 'surface' || !x.tone ? 'bg-surface2' : 'bg-black/10')}><Ico n={x.icon} /></span>
        <div className="relative mt-auto pt-6">
          <h3 className={cx('font-display font-bold leading-tight', x.size === 'l' ? 'text-lg sm:text-4xl' : 'text-lg sm:text-xl')}>{x.title}</h3>
          {x.text && <p className={cx('mt-1.5 sm:mt-2 max-sm:text-sm leading-relaxed', x.tone === 'surface' || !x.tone ? 'text-muted' : 'opacity-80')}>{x.text}</p>}
        </div>
      </div>)}
    </div>
  </Shell>;
}

export function HowItWorks({ s }: { s: S }) {
  const d = s.data;
  const [tab, setTab] = useState<'brand' | 'creator'>('brand');
  const steps = (tab === 'brand' ? d.brand_steps : d.creator_steps) || [];
  return <Shell s={s}>
    <Heading d={d} s={s} />
    <div className="flex sm:justify-center mb-5 sm:mb-10"><Segmented value={tab} onChange={(v) => setTab(v as any)} options={[{ value: 'brand', label: d.tab_brand }, { value: 'creator', label: d.tab_creator }]} /></div>
    <ol style={{ ['--rail' as any]: '62%' }} className="rail relative grid gap-4 md:grid-cols-4">
      <span aria-hidden className="hidden md:block absolute top-7 left-[12%] right-[12%] perf" />
      {steps.map((x: any, i: number) => <li key={tab + i} className="relative sm:text-center md:px-2 max-sm:rounded-lg max-sm:border max-sm:border-line max-sm:bg-surface max-sm:p-4">
        <span className={cx('relative sm:mx-auto size-11 sm:size-14 grid place-items-center rounded-full text-xl border-4 border-bg', i === steps.length - 1 ? 'bg-brand text-onbrand' : 'bg-surface2')}><Ico n={x.icon} /></span>
        <div className="mt-3 sm:mt-4 text-xs font-medium text-muted">Step {i + 1}</div>
        <h3 className="font-display text-lg font-bold mt-1">{x.title}</h3>
        <p className="text-muted mt-1.5 text-sm sm:text-[15px]">{x.text}</p>
      </li>)}
    </ol>
  </Shell>;
}

export function AudienceSplit({ s }: { s: S }) {
  const d = s.data;
  return <Shell s={s}>
    <Heading d={d} s={s} />
    <div className="grid gap-3 sm:gap-4 lg:grid-cols-2">
      {(d.cards || []).map((c: any, i: number) => {
        const solid = c.tone === 'brand' || c.tone === 'accent';
        return <div key={i} className={cx('relative overflow-hidden rounded-xl p-7 sm:p-10 flex flex-col min-h-[420px]', toneBg(c.tone))}>
          {c.image && <img src={c.image} alt="" className="absolute right-0 bottom-0 w-1/2 max-w-[260px] object-contain opacity-90" />}
          {c.tag && <span className={cx('self-start sticker text-xs', solid ? 'bg-black text-white' : 'bg-brand text-onbrand')}>{c.tag}</span>}
          <h3 className="mt-4 sm:mt-6 font-display text-2xl sm:text-[2.6rem] font-extrabold leading-[1] max-w-[14ch]" style={{ letterSpacing: '-.04em' }}>{c.title}</h3>
          {c.text && <p className={cx('mt-4 max-w-md', solid ? 'opacity-80' : 'text-muted')}>{c.text}</p>}
          {c.points?.length > 0 && <ul className="mt-6 grid sm:grid-cols-2 gap-2 max-w-md">{c.points.map((p: string, k: number) => <li key={k} className="flex items-center gap-2 font-medium"><I n="check" className="text-sm" />{p}</li>)}</ul>}
          <div className="mt-auto pt-5 sm:pt-8"><CmsButton b={c.button ? { ...c.button, style: solid ? 'soft' : c.button.style } : undefined} size="lg" className={solid ? '!bg-black !text-white hover:!bg-black/85' : ''} /></div>
        </div>;
      })}
    </div>
  </Shell>;
}

export function Testimonials({ s }: { s: S }) {
  const d = s.data;
  return <Shell s={s}>
    <Heading d={d} s={s} />
    <div style={{ ['--rail' as any]: '80%' }} className="rail grid gap-4 md:grid-cols-3">
      {(d.items || []).map((x: any, i: number) => <figure key={i} className={cx('card card-pad flex flex-col', i === 1 && 'md:-translate-y-4')}>
        <div className="text-accent text-sm">{Array.from({ length: Number(x.rating) || 5 }).map((_, k) => <I key={k} n="star" />)}</div>
        <blockquote className="mt-3 sm:mt-4 font-display text-[17px] sm:text-xl leading-snug flex-1">“{x.quote}”</blockquote>
        <figcaption className="mt-6 flex items-center gap-3">
          {x.avatar ? <img src={x.avatar} alt="" className="size-11 rounded-full object-cover" /> : <span className="size-11 rounded-full bg-surface2 grid place-items-center font-semibold">{(x.name || '?')[0]}</span>}
          <div><div className="font-semibold">{x.name}</div><div className="text-sm text-muted">{[x.role, x.city].filter(Boolean).join(', ')}</div></div>
        </figcaption>
      </figure>)}
    </div>
  </Shell>;
}

export function Faq({ s }: { s: S }) {
  const d = s.data;
  const [open, setOpen] = useState<number | null>(0);
  return <Shell s={s}>
    <div className="grid gap-10 lg:grid-cols-[1fr_1.6fr]">
      <Heading d={d} s={{ ...s, settings: { ...s.settings, align: 'left' } }} className="!mb-0 lg:sticky lg:top-24 self-start" />
      <div className="divide-y divide-line border-y border-line">
        {(d.items || []).map((x: any, i: number) => <div key={i}>
          <button onClick={() => setOpen(open === i ? null : i)} aria-expanded={open === i} className="w-full flex items-center justify-between gap-4 py-5 text-left font-display text-lg font-semibold">
            {x.q}<span className={cx('size-8 shrink-0 grid place-items-center rounded-full bg-surface2 transition', open === i && 'rotate-45 bg-brand text-onbrand')}><I n="plus" /></span>
          </button>
          <div className={cx('grid transition-[grid-template-rows] duration-300', open === i ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]')}><div className="overflow-hidden"><p className="pb-5 text-muted leading-relaxed max-w-[65ch]">{x.a}</p></div></div>
        </div>)}
      </div>
    </div>
  </Shell>;
}

export function ComparisonTable({ s }: { s: S }) {
  const d = s.data;
  const cell = (v: string, mine: boolean) => v === '✓' ? <I n="check" className={mine ? 'text-brand text-lg' : 'text-muted'} /> : v === '✕' ? <I n="xmark" className="text-danger/70" /> : v === '~' ? <I n="minus" className="text-muted" /> : <span>{v}</span>;
  return <Shell s={s}>
    <Heading d={d} s={s} />
    <div className="mx-auto max-w-3xl overflow-hidden rounded-lg border border-line">
      <table className="w-full text-left">
        <thead><tr className="bg-surface2"><th className="p-4 font-medium text-muted"></th><th className="p-4 text-center font-display text-lg bg-brand text-onbrand">{d.col_a}</th><th className="p-4 text-center font-display text-lg">{d.col_b}</th></tr></thead>
        <tbody>{(d.rows || []).map((r: any, i: number) => <tr key={i} className="border-t border-line"><td className="p-4 font-medium">{r.feature}</td><td className="p-4 text-center bg-brand/[.06]">{cell(r.a, true)}</td><td className="p-4 text-center">{cell(r.b, false)}</td></tr>)}</tbody>
      </table>
    </div>
  </Shell>;
}

export function ImageText({ s }: { s: S }) {
  const d = s.data;
  return <Shell s={s}>
    <div className={cx('grid items-center gap-10 lg:gap-16 lg:grid-cols-2', d.image_side === 'left' && 'lg:[&>*:first-child]:order-2')}>
      <div>
        <Heading d={d} s={{ ...s, settings: { ...s.settings, align: 'left' } }} className="!mb-5" />
        {d.text && <div className="prose-k" dangerouslySetInnerHTML={{ __html: d.text }} />}
        {d.points?.length > 0 && <ul className="mt-5 space-y-2">{d.points.map((p: string, i: number) => <li key={i} className="flex gap-3"><I n="check" className="text-brand mt-1" />{p}</li>)}</ul>}
        <div className="mt-7"><CmsButton b={d.button} /></div>
      </div>
      {d.image ? <img src={d.image} alt={d.image_alt || ''} loading="lazy" className="w-full rounded-xl border border-line object-cover aspect-[4/3]" /> : <div className="aspect-[4/3] rounded-xl bg-surface2" />}
    </div>
  </Shell>;
}

export function RichText({ s }: { s: S }) {
  const d = s.data;
  return <Shell s={s}>
    <article className={cx('mx-auto', d.width === 'wide' ? 'max-w-5xl' : 'max-w-3xl')}>
      {d.title && <h1 className="h-section mb-8">{d.title}</h1>}
      <div className="prose-k max-w-none" dangerouslySetInnerHTML={{ __html: d.body || '' }} />
    </article>
  </Shell>;
}

export function LogoCloud({ s }: { s: S }) {
  const d = s.data;
  if (!d.logos?.length) return null;
  return <Shell s={s}>
    {d.title && <p className="text-center text-muted mb-8">{d.title}</p>}
    <div className="flex flex-wrap items-center justify-center gap-x-10 gap-y-6">
      {d.logos.map((l: any, i: number) => { const img = l.image ? <img src={l.image} alt={l.name} className="h-8 sm:h-10 w-auto object-contain opacity-70 hover:opacity-100 grayscale hover:grayscale-0 transition" /> : <span className="font-display text-xl font-bold text-muted">{l.name}</span>;
        return l.url ? <a key={i} href={l.url} target="_blank" rel="noopener nofollow">{img}</a> : <span key={i}>{img}</span>; })}
    </div>
  </Shell>;
}

export function CaseStudies({ s }: { s: S }) {
  const d = s.data;
  if (!d.items?.length) return null;
  return <Shell s={s}>
    <Heading d={d} s={s} />
    <div className="grid gap-4 md:grid-cols-3">{d.items.map((x: any, i: number) => {
      const body = <><div className="relative aspect-[16/10] bg-surface2">{x.image && <img src={x.image} alt="" loading="lazy" className="size-full object-cover" />}<span className="absolute left-4 bottom-4 sticker bg-brand text-onbrand text-lg">{x.result}</span></div>
        <div className="p-5"><div className="font-display text-lg font-bold">{x.brand}</div><div className="text-sm text-muted">{x.city}</div>{x.text && <p className="mt-3 text-[15px] text-muted leading-relaxed">{x.text}</p>}</div></>;
      return x.url ? <a key={i} href={x.url} className="card overflow-hidden hover:border-linestrong">{body}</a> : <div key={i} className="card overflow-hidden">{body}</div>;
    })}</div>
  </Shell>;
}
