import { Link } from '@inertiajs/react';
import { ReactNode } from 'react';
import { cx } from '@/lib/format';
import { I } from '@/Components/ui';

export type S = { id: number; type: string; data: any; settings: any; hidden?: boolean };

/** Applies the common section settings (background, spacing, align, device, animation). */
export function Shell({ s, children, className, bleed }: { s: S; children: ReactNode; className?: string; bleed?: boolean }) {
  const st = s.settings || {};
  const bg = { none: '', surface: 'bg-elevated border-y border-line', soft: 'bg-brand/[.06]', glow: 'relative overflow-hidden', inverse: 'bg-ink text-inverse' }[st.background as string] ?? '';
  const pad = { none: 'py-0', sm: 'py-7 sm:py-12', md: 'py-9 sm:py-20', lg: 'py-11 sm:py-28' }[st.spacing as string] ?? 'py-9 sm:py-20';
  const dev = st.device === 'desktop' ? 'hidden md:block' : st.device === 'mobile' ? 'md:hidden' : '';
  return <section id={st.anchor || undefined} data-section={s.type} className={cx(bg, pad, dev, s.hidden && 'opacity-40 outline-dashed outline-2 outline-warning', className)}>
    {st.background === 'glow' && <div aria-hidden className="pointer-events-none absolute -top-40 left-1/2 -translate-x-1/2 h-[480px] w-[900px] rounded-full bg-brand/20 blur-[120px]" />}
    {bleed ? children : <div className="container-k relative">{children}</div>}
  </section>;
}

/** Heading block. `highlight` continues the headline on its own line — no colour tricks. */
export function Heading({ d, s, className, action, light }: { d: any; s: S; className?: string; action?: ReactNode; light?: boolean }) {
  const center = (s.settings?.align ?? 'center') === 'center';
  if (!d.title && !d.highlight && !d.eyebrow && !d.subtitle) return null;
  const anim = s.settings?.animate && s.settings.animate !== 'none' ? s.settings.animate : undefined;
  return <div className={cx('mb-5 sm:mb-12', center ? 'sm:text-center mx-auto max-w-3xl' : 'flex flex-wrap items-end justify-between gap-x-6 gap-y-3', className)} data-aos={anim}>
    <div className={center ? '' : 'max-w-2xl'}>
      {d.eyebrow && <p className={cx('inline-flex items-center gap-2 text-sm font-medium mb-3', light ? 'text-inverse/70' : 'text-muted', 'max-sm:mb-1.5 max-sm:text-xs')}><span className="size-1.5 rounded-full bg-pop" />{d.eyebrow}</p>}
      {(d.title || d.highlight) && <h2 className="h-section">{d.title}{d.highlight && <><br className="hidden sm:block" /> {d.highlight}</>}</h2>}
      {d.subtitle && <p className={cx('lede mt-2 sm:mt-4', center && 'mx-auto')}>{d.subtitle}</p>}
    </div>
    {action}
  </div>;
}

export function CmsButton({ b, className, size }: { b?: { label?: string; url?: string; style?: string }; className?: string; size?: 'sm' | 'lg' }) {
  if (!b?.label || !b?.url) return null;
  const ext = /^https?:\/\//.test(b.url) && typeof window !== 'undefined' && !b.url.startsWith(window.location.origin);
  const cls = cx('btn', 'btn-' + (b.style || 'primary'), size && 'btn-' + size, className);
  return ext ? <a href={b.url} className={cls} target="_blank" rel="noopener">{b.label}</a> : <Link href={b.url} className={cls}>{b.label}</Link>;
}

export const Ico = ({ n, className }: { n?: string; className?: string }) => n ? <I n={n} className={className} /> : null;

export const toneBg = (t?: string) => ({ brand: 'bg-brand text-onbrand', accent: 'bg-accent text-black', pop: 'bg-pop text-white', surface: 'bg-surface border border-line', inverse: 'bg-ink text-inverse' } as any)[t || 'surface'] ?? 'bg-surface border border-line';
