import { Head, Link, usePage } from '@inertiajs/react';
import { ReactNode, useEffect, useRef, useState, forwardRef, createContext, useContext, useId } from 'react';
import { createPortal } from 'react-dom';
import { cx } from '@/lib/format';
import { ShellCtx } from '@/lib/shell';

export const I = ({ n, className = '', solid = true, brand = false }: { n: string; className?: string; solid?: boolean; brand?: boolean }) =>
  <i aria-hidden className={cx(brand ? 'fa-brands' : solid ? 'fa-solid' : 'fa-regular', n.startsWith('fa-') ? n : 'fa-' + n, className)} />;

type BtnProps = { children?: ReactNode; variant?: 'primary' | 'outline' | 'ghost' | 'danger' | 'soft' | 'link'; size?: 'sm' | 'md' | 'lg'; icon?: string; iconRight?: string;
  href?: string; loading?: boolean; className?: string; type?: 'button' | 'submit'; disabled?: boolean; onClick?: (e: any) => void; method?: any; data?: any; external?: boolean; title?: string; preserveScroll?: boolean };
export function Button({ children, variant = 'primary', size = 'md', icon, iconRight, href, loading, className, type = 'button', disabled, onClick, method, data, external, title, preserveScroll }: BtnProps) {
  const cls = cx('btn', 'btn-' + variant, size !== 'md' && 'btn-' + size, className);
  const inner = <>{loading ? <I n="spinner" className="animate-spin" /> : icon && <I n={icon} />}{children}{iconRight && <I n={iconRight} className="text-[.85em]" />}</>;
  if (href && external) return <a href={href} className={cls} target="_blank" rel="noopener" title={title}>{inner}</a>;
  if (href) return <Link href={href} method={method} data={data} as={method && method !== 'get' ? 'button' : 'a'} className={cls} preserveScroll={preserveScroll} title={title}>{inner}</Link>;
  return <button type={type} className={cls} disabled={disabled || loading} onClick={onClick} title={title}>{inner}</button>;
}

export const IconBtn = ({ icon, label, onClick, href, className, tone }: { icon: string; label: string; onClick?: () => void; href?: string; className?: string; tone?: string }) =>
  href ? <Link href={href} className={cx('btn-icon', tone, className)} aria-label={label} title={label}><I n={icon} /></Link>
    : <button type="button" onClick={onClick} className={cx('btn-icon', tone, className)} aria-label={label} title={label}><I n={icon} /></button>;

/** Field gives its first Input/Textarea/Select an id, so tapping the label focuses the box and screen readers read the label. */
const FieldCtx = createContext<{ id: string; err?: string; describedBy?: string } | null>(null);
const useFieldProps = (p: any) => {
  const f = useContext(FieldCtx);
  if (!f) return p;
  return { id: p.id ?? f.id, 'aria-invalid': f.err ? true : p['aria-invalid'], 'aria-describedby': p['aria-describedby'] ?? f.describedBy, ...p };
};

export function Field({ label, error, help, children, className, htmlFor, optional }: { label?: ReactNode; error?: string; help?: ReactNode; children: ReactNode; className?: string; htmlFor?: string; optional?: boolean }) {
  const auto = useId();
  const id = htmlFor ?? 'f' + auto.replace(/:/g, '');
  return <FieldCtx.Provider value={{ id, err: error, describedBy: error || help ? id + '-h' : undefined }}><div className={className}>
    {label && <label htmlFor={id} className="field-label">{label}{optional && <span className="text-muted font-normal"> · optional</span>}</label>}
    {children}
    {error ? <p id={id + '-h'} className="field-error" role="alert">{error}</p> : help ? <p id={id + '-h'} className="field-help">{help}</p> : null}
  </div></FieldCtx.Provider>;
}

export const Input = forwardRef<HTMLInputElement, any>(({ className, prefix, suffix, ...raw }, ref) => {
  const p = useFieldProps(raw);
  return prefix || suffix
    ? <div className={cx('relative flex items-center', className)}>
        {prefix && <span className="absolute left-3.5 text-muted text-sm pointer-events-none">{prefix}</span>}
        {/* padding grows with the prefix text ("₹" vs "+91") so typed digits never sit under it */}
        <input ref={ref} {...p} className={cx('input', suffix && 'pr-12')} style={{ ...(p.style || {}), ...(prefix ? { paddingLeft: `calc(0.875rem + ${typeof prefix === 'string' ? Math.max(1, prefix.length) * 0.62 : 1.1}em + 0.55rem)` } : {}) }} />
        {suffix && <span className="absolute right-3.5 text-muted text-sm pointer-events-none">{suffix}</span>}
      </div>
    : <input ref={ref} {...p} className={cx('input', className)} />;
});

export const Textarea = forwardRef<HTMLTextAreaElement, any>(({ className, rows = 4, ...raw }, ref) => { const p = useFieldProps(raw); return <textarea ref={ref} rows={rows} {...p} className={cx('input', className)} />; });

export function Select({ options, placeholder, className, ...raw }: any) {
  const p = useFieldProps(raw);
  const list = Array.isArray(options) ? options : Object.entries(options || {}).map(([value, label]) => ({ value, label }));
  return <select {...p} className={cx('input', className)}>
    {placeholder !== undefined && <option value="">{placeholder}</option>}
    {list.map((o: any) => typeof o === 'string' ? <option key={o} value={o}>{/^[a-z][a-z0-9_]*$/.test(o) ? o.charAt(0).toUpperCase() + o.slice(1).replace(/_/g, ' ') : o}</option> : <option key={String(o.value)} value={o.value}>{o.label}</option>)}
  </select>;
}

export function Toggle({ checked, onChange, label, help, disabled }: { checked: boolean; onChange: (v: boolean) => void; label?: ReactNode; help?: ReactNode; disabled?: boolean }) {
  return <label className={cx('flex items-start gap-3 cursor-pointer select-none', disabled && 'opacity-50 pointer-events-none')}>
    <button type="button" role="switch" aria-checked={checked} onClick={() => onChange(!checked)}
      className={cx('relative mt-0.5 h-6 w-11 shrink-0 rounded-full transition-colors', checked ? 'bg-brand' : 'bg-linestrong')}>
      <span className={cx('absolute top-0.5 left-0.5 size-5 rounded-full bg-white shadow transition-transform', checked && 'translate-x-5')} />
    </button>
    {(label || help) && <span><span className="block text-sm font-medium">{label}</span>{help && <span className="block text-xs text-muted mt-0.5">{help}</span>}</span>}
  </label>;
}

export const Check = ({ checked, onChange, label, className }: any) =>
  <label className={cx('inline-flex items-start gap-3 text-sm cursor-pointer py-1 min-h-[28px]', className)}>
    <input type="checkbox" checked={!!checked} onChange={(e) => onChange(e.target.checked)} className="size-5 mt-px shrink-0 rounded accent-[rgb(var(--brand))]" /><span>{label}</span>
  </label>;

export const Badge = ({ tone = 'muted', children, icon, className }: { tone?: string; children: ReactNode; icon?: string; className?: string }) =>
  <span className={cx('badge', 'badge-' + tone, className)}>{icon && <I n={icon} className="text-[.8em]" />}{children}</span>;

export function Avatar({ src, name, size = 40, className, ring }: { src?: string | null; name?: string; size?: number; className?: string; ring?: boolean }) {
  const [err, setErr] = useState(false);
  const initials = (name || '?').split(/\s+/).map((w) => w[0]).slice(0, 2).join('').toUpperCase();
  return <span className={cx('relative inline-grid place-items-center shrink-0 overflow-hidden rounded-full bg-surface2 text-muted font-semibold', ring && 'ring-2 ring-brand ring-offset-2 ring-offset-bg', className)} style={{ width: size, height: size, fontSize: size * 0.36 }}>
    {src && !err ? <img src={src} alt={name || ''} loading="lazy" onError={() => setErr(true)} className="size-full object-cover" /> : initials}
  </span>;
}

export const Card = ({ children, className, pad = true, as: As = 'div', ...p }: any) => <As className={cx('card', pad && 'card-pad', className)} {...p}>{children}</As>;

export function SectionHead({ title, sub, action, className }: { title: ReactNode; sub?: ReactNode; action?: ReactNode; className?: string }) {
  return <div className={cx('flex flex-wrap items-end justify-between gap-3 mb-4', className)}>
    <div><h2 className="font-display text-xl font-bold">{title}</h2>{sub && <p className="text-sm text-muted mt-0.5">{sub}</p>}</div>{action}
  </div>;
}

export function PageHeader({ title, sub, actions, back, children }: { title: ReactNode; sub?: ReactNode; actions?: ReactNode; back?: string; children?: ReactNode }) {
  const shell = useContext(ShellCtx);
  useEffect(() => { shell?.setBar({ title, back: back ?? undefined }); return () => shell?.setBar(null); }, [typeof title === 'string' ? title : '', back]);
  return <header className="mb-6">
    {back && <Link href={back} className={cx('items-center gap-2 text-sm text-muted hover:text-ink mb-3', shell ? 'hidden lg:inline-flex' : 'inline-flex')}><I n="arrow-left" />Back</Link>}
    <div className="flex flex-wrap items-start justify-between gap-4">
      <div className="min-w-0"><h1 className="font-display text-[clamp(1.6rem,3vw,2.25rem)] font-bold leading-tight">{title}</h1>{sub && <p className="text-muted mt-1">{sub}</p>}</div>
      {actions && <div className="flex flex-wrap gap-2">{actions}</div>}
    </div>{children}
  </header>;
}

export function Tabs({ tabs, value, onChange, className }: { tabs: { value: string; label: ReactNode; count?: number; href?: string }[]; value: string; onChange?: (v: string) => void; className?: string }) {
  return <div className={cx('scroll-x gap-1 border-b border-line', className)} role="tablist">
    {tabs.map((t) => {
      const cls = cx('relative shrink-0 px-3.5 py-2.5 text-sm font-medium transition', value === t.value ? 'text-ink' : 'text-muted hover:text-ink');
      const inner = <>{t.label}{t.count ? <span className="ml-1.5 badge badge-muted">{t.count}</span> : null}{value === t.value && <span className="absolute inset-x-2 -bottom-px h-0.5 rounded-full bg-brand" />}</>;
      return t.href ? <Link key={t.value} href={t.href} preserveScroll className={cls} role="tab" aria-selected={value === t.value}>{inner}</Link>
        : <button key={t.value} type="button" onClick={() => onChange?.(t.value)} className={cls} role="tab" aria-selected={value === t.value}>{inner}</button>;
    })}
  </div>;
}

export const Segmented = ({ options, value, onChange, className }: { options: { value: string; label: ReactNode }[]; value: string; onChange: (v: string) => void; className?: string }) =>
  <div className={cx('inline-flex rounded-full bg-surface2 p-1', className)}>
    {options.map((o) => <button key={o.value} type="button" onClick={() => onChange(o.value)} className={cx('rounded-full px-4 h-9 text-sm font-semibold transition', value === o.value ? 'bg-bg text-ink shadow-sm' : 'text-muted hover:text-ink')}>{o.label}</button>)}
  </div>;

export function Empty({ icon = 'inbox', title, text, action, className }: { icon?: string; title: ReactNode; text?: ReactNode; action?: ReactNode; className?: string }) {
  return <div className={cx('grid place-items-center text-center py-14 px-6 rounded-lg border border-dashed border-linestrong', className)}>
    <div className="size-14 grid place-items-center rounded-2xl bg-surface2 text-muted text-xl mb-4"><I n={icon} /></div>
    <h3 className="font-display text-lg font-bold">{title}</h3>{text && <p className="text-sm text-muted mt-1 max-w-sm">{text}</p>}{action && <div className="mt-5">{action}</div>}
  </div>;
}

export function Stat({ label, value, hint, icon, tone, trend, className }: { label: ReactNode; value: ReactNode; hint?: ReactNode; icon?: string; tone?: string; trend?: number | null; className?: string }) {
  return <div className={cx('card k-wedge p-4 sm:p-5', className)}>
    <div className="flex items-start justify-between gap-2 text-sm text-muted"><span className="min-w-0 leading-snug">{label}</span>{icon && <span className={cx('size-8 shrink-0 grid place-items-center rounded-full', tone ? `bg-${tone}/15 text-${tone}` : 'bg-surface2')}><I n={icon} /></span>}</div>
    <div className="font-display text-2xl sm:text-[1.75rem] font-bold mt-2 tabular-nums">{value}</div>
    {(hint || trend != null) && <div className="text-xs text-muted mt-1 flex items-center gap-2">
      {trend != null && <span className={trend >= 0 ? 'text-success' : 'text-danger'}><I n={trend >= 0 ? 'arrow-trend-up' : 'arrow-trend-down'} /> {Math.abs(trend)}%</span>}{hint}</div>}
  </div>;
}

export function Modal({ open, onClose, title, children, footer, size = 'md' }: { open: boolean; onClose: () => void; title?: ReactNode; children: ReactNode; footer?: ReactNode; size?: 'sm' | 'md' | 'lg' | 'xl' }) {
  const [mounted, setMounted] = useState(false);
  useEffect(() => setMounted(true), []);
  useEffect(() => {
    if (!open) return;
    const k = (e: KeyboardEvent) => e.key === 'Escape' && onClose();
    document.addEventListener('keydown', k); document.body.style.overflow = 'hidden';
    return () => { document.removeEventListener('keydown', k); document.body.style.overflow = ''; };
  }, [open]);
  if (!mounted || !open) return null;
  const w = { sm: 'sm:max-w-md', md: 'sm:max-w-lg', lg: 'sm:max-w-2xl', xl: 'sm:max-w-4xl' }[size];
  return createPortal(<div className="fixed inset-0 z-modal flex items-end sm:items-center justify-center" role="dialog" aria-modal>
    <div className="absolute inset-0 bg-black/60 backdrop-blur-sm" onClick={onClose} />
    <div className={cx('relative w-full max-h-[92dvh] sm:max-h-[86dvh] flex flex-col bg-elevated border border-line rounded-t-xl sm:rounded-lg shadow-lg overflow-hidden', w)}>
      <div className="sheet-grip" aria-hidden />
      <div className="flex items-center justify-between gap-3 pl-5 pr-3 py-3 border-b border-line shrink-0">
        <h2 className="font-display text-lg font-bold leading-tight min-w-0 truncate">{title}</h2><IconBtn icon="xmark" label="Close" onClick={onClose} />
      </div>
      <div className="px-5 scroll-panel flex-1" style={{ paddingTop: 16, paddingBottom: 20 }}>{children}</div>
      {footer && <div className="px-5 py-3 border-t border-line flex flex-wrap justify-end gap-2 safe-b shrink-0 bg-elevated">{footer}</div>}
    </div>
  </div>, document.body);
}

export function Dropdown({ trigger, children, align = 'right', className }: { trigger: ReactNode; children: ReactNode; align?: 'left' | 'right'; className?: string }) {
  const [open, setOpen] = useState(false);
  const ref = useRef<HTMLDivElement>(null);
  useEffect(() => {
    const c = (e: MouseEvent) => ref.current && !ref.current.contains(e.target as Node) && setOpen(false);
    document.addEventListener('mousedown', c); return () => document.removeEventListener('mousedown', c);
  }, []);
  return <div ref={ref} className={cx('relative', className)}>
    <div onClick={() => setOpen((o) => !o)}>{trigger}</div>
    {open && <div className={cx('absolute z-sheet mt-2 min-w-[220px] rounded-md border border-line bg-elevated p-1.5 shadow-lg', align === 'right' ? 'right-0' : 'left-0')} onClick={() => setOpen(false)}>{children}</div>}
  </div>;
}
export const MenuLink = ({ href, icon, children, method, danger, onClick }: any) => {
  const cls = cx('flex w-full items-center gap-3 rounded-sm px-3 py-2 text-sm hover:bg-surface2', danger && 'text-danger');
  return href ? <Link href={href} method={method} as={method ? 'button' : 'a'} className={cls}>{icon && <I n={icon} className="w-4 text-muted" />}{children}</Link>
    : <button type="button" onClick={onClick} className={cls}>{icon && <I n={icon} className="w-4 text-muted" />}{children}</button>;
};

export function Pagination({ meta, links }: { meta?: any; links?: any[] }) {
  const l = links ?? meta?.links;
  if (!l || l.length <= 3) return null;
  return <nav className="flex flex-wrap items-center justify-center gap-1 mt-8" aria-label="Pagination">
    {l.map((x: any, i: number) => x.url
      ? <Link key={i} href={x.url} preserveScroll className={cx('min-w-9 h-9 px-3 grid place-items-center rounded-full text-sm', x.active ? 'bg-brand text-onbrand font-semibold' : 'hover:bg-surface2')} dangerouslySetInnerHTML={{ __html: x.label }} />
      : <span key={i} className="min-w-9 h-9 px-3 grid place-items-center text-sm text-muted/60" dangerouslySetInnerHTML={{ __html: x.label }} />)}
  </nav>;
}

export const SimplePager = ({ prev, next }: { prev?: string | null; next?: string | null }) =>
  (prev || next) ? <div className="flex justify-between mt-6">{prev ? <Button href={prev} variant="soft" icon="arrow-left" size="sm">Previous</Button> : <span />}{next && <Button href={next} variant="soft" size="sm" iconRight="arrow-right">Next</Button>}</div> : null;

export function Title({ children }: { children?: string }) {
  const seo = (usePage().props as any).seo;
  return <Head title={children ?? seo?.title ?? ''} />;
}

/** Rating as icons (never text stars). */
export function Stars({ value, size = 'text-sm', className }: { value: number; size?: string; className?: string }) {
  const v = Math.max(0, Math.min(5, Number(value) || 0));
  return <span className={cx('inline-flex items-center gap-0.5', size, className)} aria-label={`${v} / 5`}>{[0, 1, 2, 3, 4].map((i) => <I key={i} n={v >= i + 1 ? 'star' : v > i ? 'star-half-stroke' : 'star'} solid={v > i} className={v > i ? 'text-accent' : 'text-linestrong'} />)}</span>;
}

/** Rank 1-3 as a coloured medal icon (gold / silver / bronze). */
export function Medal({ rank, className }: { rank: number; className?: string }) {
  const tone = ['#E8B04A', '#A7B1BC', '#C27A4A'][rank - 1];
  return tone ? <span className={cx('inline-grid place-items-center size-7 rounded-full', className)} style={{ background: tone + '26', color: tone }} aria-label={`#${rank}`}><I n="medal" /></span> : <span className={className}>{rank}</span>;
}

export const Skeleton = ({ className }: { className?: string }) => <div className={cx('skeleton', className)} />;

export function Progress({ value, className, tone = 'brand' }: { value: number; className?: string; tone?: string }) {
  return <div className={cx('h-2 rounded-full bg-surface2 overflow-hidden', className)}><div className={`h-full rounded-full bg-${tone} transition-[width] duration-700`} style={{ width: Math.max(0, Math.min(100, value)) + '%' }} /></div>;
}

export function Kbd({ children }: { children: ReactNode }) {
  return <kbd className="inline-grid place-items-center min-w-6 h-6 px-1.5 rounded-xs border border-line bg-surface2 text-[11px] font-medium text-muted">{children}</kbd>;
}

export function Copy({ text, label = 'Copy', className }: { text: string; label?: string; className?: string }) {
  const [done, setDone] = useState(false);
  return <Button variant="soft" size="sm" icon={done ? 'check' : 'copy'} className={className} onClick={() => { navigator.clipboard?.writeText(text); setDone(true); setTimeout(() => setDone(false), 1600); }}>{done ? 'Copied' : label}</Button>;
}

export function Alert({ tone = 'info', icon, title, children, action, className }: { tone?: string; icon?: string; title?: ReactNode; children?: ReactNode; action?: ReactNode; className?: string }) {
  return <div className={cx('flex gap-3 rounded-md border p-4', `border-${tone}/30 bg-${tone}/10`, className)} role="status">
    <I n={icon ?? ({ danger: 'circle-exclamation', warning: 'triangle-exclamation', success: 'circle-check', brand: 'circle-check', accent: 'lightbulb' } as any)[tone] ?? 'circle-info'} className={`text-${tone} mt-0.5`} />
    <div className="flex-1 min-w-0 text-sm">{title && <div className="font-semibold mb-0.5">{title}</div>}{children}</div>{action}
  </div>;
}
