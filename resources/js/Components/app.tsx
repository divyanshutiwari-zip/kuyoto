import { Link } from '@inertiajs/react';
import { ReactNode, useEffect, useState } from 'react';
import { createPortal } from 'react-dom';
import { I } from './ui';
import { cx } from '@/lib/format';

/**
 * App-native building blocks for the logged-in brand & creator panels.
 * They make every screen look and behave like a phone app: one clear next action,
 * grouped list rows, full-screen sheets and a sticky action bar above the tab bar.
 */

import { useShell } from '@/lib/shell';
export { ShellCtx, useShell } from '@/lib/shell';

/** Sticky bottom action bar on phones (sits above the tab bar), a normal block on desktop. */
export function StickyAction({ children, className, desktop = true }: { children: ReactNode; className?: string; desktop?: boolean }) {
  const s = useShell();
  const tab = s?.tabbar ?? false;
  return <>
    <div className="lg:hidden h-24" aria-hidden />
    <div className={cx('lg:hidden fixed inset-x-0 z-30 px-3 pt-2.5 pb-2.5 border-t border-line bg-bg/92 backdrop-blur-xl', tab ? 'bottom-[64px]' : 'bottom-0 safe-b-pad')}>
      <div className={cx('flex items-center gap-2 max-w-xl mx-auto', className)}>{children}</div>
    </div>
    {desktop && <div className={cx('hidden lg:flex items-center gap-2', className)}>{children}</div>}
  </>;
}

/** iOS-settings style group of rows. */
export function ListGroup({ title, children, className, foot }: { title?: ReactNode; children: ReactNode; className?: string; foot?: ReactNode }) {
  return <section className={className}>
    {title && <h3 className="k-label px-1 mb-2">{title}</h3>}
    <div className="card overflow-hidden divide-y divide-line" style={{ padding: 0 }}>{children}</div>
    {foot && <p className="px-1 mt-2 text-xs text-muted">{foot}</p>}
  </section>;
}

export function ListRow({ href, onClick, icon, tone = 'muted', label, sub, right, chevron = true, danger, method, external, img }: {
  href?: string; onClick?: () => void; icon?: string; tone?: string; label: ReactNode; sub?: ReactNode; right?: ReactNode; chevron?: boolean; danger?: boolean; method?: any; external?: boolean; img?: ReactNode;
}) {
  const inner = <>
    {img ?? (icon && <span className={cx('size-9 shrink-0 grid place-items-center rounded-[11px] text-[15px]', danger ? 'bg-danger/12 text-danger' : tone === 'muted' ? 'bg-surface2 text-ink/70' : `bg-${tone}/15 text-${tone}`)}><I n={icon} /></span>)}
    <span className="flex-1 min-w-0 text-left">
      <span className={cx('block font-medium text-[15px] leading-tight truncate', danger && 'text-danger')}>{label}</span>
      {sub && <span className="block text-[13px] text-muted mt-0.5 leading-snug line-clamp-2">{sub}</span>}
    </span>
    {right && <span className="shrink-0 text-sm text-muted">{right}</span>}
    {chevron && (href || onClick) && <I n="chevron-right" className="shrink-0 text-[11px] text-muted/70" />}
  </>;
  const cls = 'flex w-full items-center gap-3 px-4 min-h-[60px] py-2.5 transition active:bg-surface2 hover:bg-surface2/60';
  if (href && external) return <a href={href} className={cls} target="_blank" rel="noopener">{inner}</a>;
  if (href) return <Link href={href} method={method} as={method && method !== 'get' ? 'button' : 'a'} className={cls}>{inner}</Link>;
  if (onClick) return <button type="button" onClick={onClick} className={cls}>{inner}</button>;
  return <div className={cls}>{inner}</div>;
}

/** Big, friendly status card at the top of a booking: what's happening + what to do now. */
export function StatusHero({ tone = 'brand', icon, eyebrow, title, text, children, className }: { tone?: string; icon: string; eyebrow?: ReactNode; title: ReactNode; text?: ReactNode; children?: ReactNode; className?: string }) {
  return <section className={cx('k-ticket relative overflow-hidden rounded-xl border p-5 sm:p-6', `border-${tone}/30`, className)} style={{ ['--at' as any]: children ? 'calc(100% - 62px)' : '50%', background: `linear-gradient(135deg, rgb(var(--${tone}) / .16), rgb(var(--${tone}) / .05) 60%, rgb(var(--surface)))` }}>
    <div className="flex items-start gap-4">
      <span className={cx('size-12 shrink-0 grid place-items-center rounded-2xl text-xl', `bg-${tone}/20 text-${tone}`)}><I n={icon} /></span>
      <div className="min-w-0 flex-1">
        {eyebrow && <div className="text-xs font-semibold uppercase tracking-wider text-muted mb-1">{eyebrow}</div>}
        <h2 className="font-display text-[1.35rem] sm:text-2xl font-extrabold leading-tight" style={{ letterSpacing: '-.03em' }}>{title}</h2>
        {text && <p className="text-[14.5px] text-ink/75 mt-1.5 leading-relaxed">{text}</p>}
      </div>
    </div>
    {children && <><div className="k-perf hidden lg:block -mx-5 sm:-mx-6 mt-5 mb-4" /><div className="flex flex-wrap gap-2">{children}</div></>}
  </section>;
}

/** Compact journey tracker (like a delivery app): dots + labels, current step highlighted. */
export function Journey({ steps, at, dead }: { steps: { label: string; icon: string }[]; at: number; dead?: boolean }) {
  return <ol className="grid" style={{ gridTemplateColumns: `repeat(${steps.length}, minmax(0,1fr))` }} aria-label="Progress">
    {steps.map((s, i) => {
      const done = !dead && i < at; const now = !dead && i === at;
      return <li key={i} className="relative flex flex-col items-center text-center">
        {i > 0 && <span className={cx('absolute top-[17px] right-1/2 w-full h-[3px] -z-0', done || now ? 'bg-brand' : 'bg-line')} />}
        <span className={cx('relative z-[1] size-9 grid place-items-center rounded-full text-[13px] transition', done ? 'bg-brand text-onbrand' : now ? 'bg-brand text-onbrand ring-4 ring-brand/25' : 'bg-surface2 text-muted', dead && 'opacity-60')}>
          <I n={done ? 'check' : s.icon} /></span>
        <span className={cx('mt-1.5 text-[10.5px] leading-tight whitespace-nowrap tracking-tight', now ? 'font-semibold text-ink' : 'text-muted')}>{s.label}</span>
      </li>;
    })}
  </ol>;
}

/** Scrollable pill tabs (Instagram / Swiggy style). */
export function PillTabs({ tabs, value, onChange, className }: { tabs: { value: string; label: ReactNode; count?: number | null; href?: string }[]; value: string; onChange?: (v: string) => void; className?: string }) {
  return <div className={cx('rail-x no-scrollbar', className)} role="tablist">
    {tabs.map((t) => {
      const on = value === t.value;
      const cls = cx('inline-flex items-center gap-1.5 h-9 px-4 rounded-full text-sm font-semibold border transition whitespace-nowrap', on ? 'bg-ink text-inverse border-ink' : 'bg-surface border-line text-ink/80 hover:border-linestrong');
      const inner = <>{t.label}{t.count ? <span className={cx('min-w-5 h-5 px-1.5 grid place-items-center rounded-full text-[11px]', on ? 'bg-brand text-onbrand' : 'bg-pop text-white')}>{t.count}</span> : null}</>;
      return t.href ? <Link key={t.value} href={t.href} preserveScroll preserveState className={cls} role="tab" aria-selected={on}>{inner}</Link>
        : <button key={t.value} type="button" onClick={() => onChange?.(t.value)} className={cls} role="tab" aria-selected={on}>{inner}</button>;
    })}
  </div>;
}

/** Full-screen sheet on phones (slides up), large centred dialog on desktop. */
export function Sheet({ open, onClose, title, sub, children, footer, progress, onBack }: { open: boolean; onClose: () => void; title?: ReactNode; sub?: ReactNode; children: ReactNode; footer?: ReactNode; progress?: number; onBack?: (() => void) | null }) {
  const [mounted, setMounted] = useState(false);
  useEffect(() => setMounted(true), []);
  useEffect(() => {
    if (!open) return;
    const k = (e: KeyboardEvent) => e.key === 'Escape' && onClose();
    document.addEventListener('keydown', k); document.body.style.overflow = 'hidden';
    return () => { document.removeEventListener('keydown', k); document.body.style.overflow = ''; };
  }, [open]);
  if (!mounted || !open) return null;
  return createPortal(<div className="fixed inset-0 z-modal flex items-end sm:items-center justify-center" role="dialog" aria-modal>
    <div className="absolute inset-0 bg-black/60 backdrop-blur-sm hidden sm:block" onClick={onClose} />
    <div className="sheet-up relative w-full h-[100dvh] sm:h-auto sm:max-h-[88dvh] sm:max-w-xl flex flex-col bg-bg sm:bg-elevated sm:border sm:border-line sm:rounded-xl sm:shadow-lg overflow-hidden">
      <header className="shrink-0 border-b border-line bg-bg/95 sm:bg-elevated backdrop-blur-xl safe-t-pad">
        <div className="h-14 flex items-center gap-2 px-2">
          <button type="button" onClick={onBack ?? onClose} className="btn-icon" aria-label={onBack ? 'Back' : 'Close'}><I n={onBack ? 'arrow-left' : 'xmark'} /></button>
          <div className="min-w-0 flex-1"><div className="font-display font-bold text-[17px] leading-tight truncate">{title}</div>{sub && <div className="text-xs text-muted truncate">{sub}</div>}</div>
          {onBack && <button type="button" onClick={onClose} className="btn-icon" aria-label="Close"><I n="xmark" /></button>}
        </div>
        {progress != null && <div className="h-[3px] bg-surface2"><div className="h-full bg-brand transition-[width] duration-500 ease-out" style={{ width: `${Math.max(4, Math.min(100, progress))}%` }} /></div>}
      </header>
      <div className="flex-1 overflow-y-auto overscroll-contain px-4 sm:px-6 py-5">{children}</div>
      {footer && <footer className="shrink-0 border-t border-line bg-bg/95 sm:bg-elevated px-4 sm:px-6 py-3 safe-b-pad">{footer}</footer>}
    </div>
  </div>, document.body);
}

/** Big tappable choice tile (used in wizards instead of tiny radio buttons). */
export function ChoiceTile({ on, onClick, icon, title, sub, right, className }: { on: boolean; onClick: () => void; icon?: string; title: ReactNode; sub?: ReactNode; right?: ReactNode; className?: string }) {
  return <button type="button" onClick={onClick} aria-pressed={on} className={cx('w-full text-left rounded-lg border-2 p-4 flex items-center gap-3.5 transition active:scale-[.99]', on ? 'border-brand bg-brand/[.08]' : 'border-line bg-surface hover:border-linestrong', className)}>
    {icon && <span className={cx('size-11 shrink-0 grid place-items-center rounded-xl text-lg', on ? 'bg-brand text-onbrand' : 'bg-surface2 text-ink/70')}><I n={icon} /></span>}
    <span className="flex-1 min-w-0"><span className="block font-semibold text-[15.5px] leading-tight">{title}</span>{sub && <span className="block text-[13px] text-muted mt-1 leading-snug">{sub}</span>}</span>
    {right}
    <span className={cx('size-6 shrink-0 grid place-items-center rounded-full border-2 text-[11px]', on ? 'border-brand bg-brand text-onbrand' : 'border-linestrong')}>{on && <I n="check" />}</span>
  </button>;
}

/** Small numbers strip (3-4 KPIs) that fits a phone row. */
export function KpiStrip({ items, className }: { items: { label: ReactNode; value: ReactNode; href?: string; tone?: string }[]; className?: string }) {
  return <div className={cx('grid gap-2', className)} style={{ gridTemplateColumns: `repeat(${items.length}, minmax(0,1fr))` }}>
    {items.map((k, i) => {
      const inner = <><div className={cx('font-display text-xl sm:text-2xl font-extrabold tabular-nums leading-none', k.tone && `text-${k.tone}`)}>{k.value}</div><div className="text-[11.5px] text-muted mt-1.5 leading-tight">{k.label}</div></>;
      return k.href ? <Link key={i} href={k.href} className="card k-wedge px-3 py-3 active:scale-[.98] transition">{inner}</Link> : <div key={i} className="card k-wedge px-3 py-3">{inner}</div>;
    })}
  </div>;
}

/** Section title used inside app screens. */
export const ScreenSection = ({ title, action, children, className }: { title: ReactNode; action?: ReactNode; children: ReactNode; className?: string }) =>
  <section className={className}><div className="flex items-end justify-between gap-3 mb-3"><h2 className="font-display text-lg sm:text-xl font-bold leading-tight">{title}</h2>{action}</div>{children}</section>;
