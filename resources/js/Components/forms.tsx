import { useEffect, useRef, useState } from 'react';
import { api } from '@/lib/http';
import { toast } from '@/lib/swal';
import { cx } from '@/lib/format';
import { I, Input } from './ui';
import { useT } from '@/lib/i18n';

/** City / town autocomplete backed by /locations.json. Lets anyone suggest a missing town. */
export function CityPicker({ value, label, onChange, placeholder, className, allowSuggest = true, slug = false }: { value?: any; label?: string | null; onChange: (id: any, item?: any) => void; placeholder?: string; className?: string; allowSuggest?: boolean; slug?: boolean }) {
  const t = useT();
  const [q, setQ] = useState(label ?? '');
  const [items, setItems] = useState<any[]>([]);
  const [open, setOpen] = useState(false);
  const [active, setActive] = useState(0);
  const box = useRef<HTMLDivElement>(null);
  useEffect(() => setQ(label ?? ''), [label]);
  useEffect(() => {
    if (!open) return;
    const h = setTimeout(() => api('/locations.json?q=' + encodeURIComponent(q)).then((r) => { setItems(r.items); setActive(0); }).catch(() => {}), 180);
    return () => clearTimeout(h);
  }, [q, open]);
  useEffect(() => {
    const c = (e: MouseEvent) => box.current && !box.current.contains(e.target as Node) && setOpen(false);
    document.addEventListener('mousedown', c); return () => document.removeEventListener('mousedown', c);
  }, []);
  const pick = (it: any) => { setQ(it.name); setOpen(false); onChange(slug ? it.slug : it.id, it); };
  const suggest = async () => {
    try { const r = await api('/locations/suggest', { body: { name: q } }); onChange(slug ? null : r.id, r); setOpen(false); }
    catch (e: any) { toast(e.message, 'error'); }
  };
  return <div ref={box} className={cx('relative', className)}>
    <div className="relative"><I n="location-dot" className="absolute left-3.5 top-1/2 -translate-y-1/2 text-pop text-sm" />
      <Input value={q} placeholder={placeholder ?? t('city.placeholder', 'City or town')} className="pl-9" autoComplete="off" onFocus={() => setOpen(true)}
        onChange={(e: any) => { setQ(e.target.value); setOpen(true); if (!e.target.value) onChange(null); }}
        onKeyDown={(e: any) => { if (e.key === 'ArrowDown') { e.preventDefault(); setActive((a) => Math.min(a + 1, items.length - 1)); } if (e.key === 'ArrowUp') { e.preventDefault(); setActive((a) => Math.max(a - 1, 0)); } if (e.key === 'Enter' && open && items[active]) { e.preventDefault(); pick(items[active]); } }} />
    </div>
    {open && (items.length > 0 || q.length > 1) && <ul className="absolute z-sheet mt-1.5 w-full max-h-72 overflow-auto rounded-md border border-line bg-elevated p-1 shadow-lg" role="listbox">
      {items.map((it, i) => <li key={it.id}><button type="button" onMouseEnter={() => setActive(i)} onClick={() => pick(it)} className={cx('w-full flex items-center justify-between gap-3 rounded-sm px-3 py-2 text-left text-sm', i === active && 'bg-surface2')}>
        <span>{it.name}{it.parent && <span className="text-muted">, {it.parent}</span>}</span><span className="text-[11px] text-muted capitalize">{it.type}</span></button></li>)}
      {allowSuggest && q.length > 1 && !items.some((i) => i.name.toLowerCase() === q.toLowerCase()) && <li><button type="button" onClick={suggest} className="w-full text-left rounded-sm px-3 py-2 text-sm text-brandink hover:bg-surface2"><I n="plus" /> {t('city.suggest', 'Add “:q” as a new town', { q })}</button></li>}
    </ul>}
  </div>;
}

/** Image upload with instant preview (value = File | existing URL). */
export function ImageInput({ value, onChange, aspect = 'aspect-square', label, className, round, check }: { value?: File | string | null; onChange: (f: File | null) => void; aspect?: string; label?: string; className?: string; round?: boolean; check?: (f: File) => Promise<string | null> }) {
  const [url, setUrl] = useState<string | null>(typeof value === 'string' ? value : null);
  const [broken, setBroken] = useState(false);
  const [busy, setBusy] = useState(false);
  const [err, setErr] = useState<string | null>(null);
  useEffect(() => { setBroken(false); if (value instanceof File) { const u = URL.createObjectURL(value); setUrl(u); return () => URL.revokeObjectURL(u); } setUrl(typeof value === 'string' ? value : null); }, [value]);
  const pick = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const f = e.target.files?.[0] ?? null;
    e.target.value = ''; // lets the same file be picked again after an error
    setErr(null);
    if (!f) return;
    if (f.size > 12 * 1024 * 1024) { setErr('Photo is larger than 12 MB — please pick a smaller one.'); return; }
    if (check) { setBusy(true); const problem = await check(f).catch(() => null); setBusy(false); if (problem) { setErr(problem); return; } }
    onChange(f);
  };
  return <div className={className}>
    <label className={cx('group relative block cursor-pointer overflow-hidden border-2 border-dashed border-linestrong bg-surface2 hover:border-brand transition', round ? 'rounded-full' : 'rounded-md', aspect, round && 'size-full')}>
      {url && !broken ? <img src={url} alt="" onError={() => setBroken(true)} className="absolute inset-0 size-full object-cover" /> : <span className="absolute inset-0 grid place-items-center text-center text-sm text-muted p-3"><span><I n="camera" className="text-xl block mb-1.5" />{label ?? 'Upload'}</span></span>}
      {url && !broken && !busy && <span className="absolute inset-0 grid place-items-center bg-black/50 text-white text-sm opacity-0 group-hover:opacity-100 transition"><span><I n="pen" /> Change</span></span>}
      {busy && <span className="absolute inset-0 grid place-items-center bg-black/60 text-white text-xs text-center p-2"><span><I n="spinner" className="fa-spin block text-lg mb-1" />Checking photo…</span></span>}
      <input type="file" accept="image/jpeg,image/png,image/webp,image/*" className="sr-only" onChange={pick} disabled={busy} />
    </label>
    {err && <p role="alert" className="mt-2 text-xs text-danger">{err}</p>}
  </div>;
}

export function TagInput({ value, onChange, placeholder, suggestions = [] }: { value: string[]; onChange: (v: string[]) => void; placeholder?: string; suggestions?: string[] }) {
  const [q, setQ] = useState('');
  const add = (s: string) => { const v = s.trim(); if (v && !value.includes(v)) onChange([...value, v]); setQ(''); };
  return <div className="input h-auto min-h-11 flex flex-wrap items-center gap-1.5 py-1.5">
    {value.map((v) => <span key={v} className="chip h-7 text-xs">{v}<button type="button" onClick={() => onChange(value.filter((x) => x !== v))} aria-label={'Remove ' + v}><I n="xmark" /></button></span>)}
    <input list="tag-suggest" value={q} onChange={(e) => setQ(e.target.value)} placeholder={value.length ? '' : placeholder} className="flex-1 min-w-[120px] bg-transparent outline-none text-[15px]"
      onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ',') { e.preventDefault(); add(q); } if (e.key === 'Backspace' && !q && value.length) onChange(value.slice(0, -1)); }} onBlur={() => q && add(q)} />
    {suggestions.length > 0 && <datalist id="tag-suggest">{suggestions.map((s) => <option key={s} value={s} />)}</datalist>}
  </div>;
}

export function ChipSelect({ options, value, onChange, multiple = false, max }: { options: { value: any; label: string; icon?: string }[]; value: any; onChange: (v: any) => void; multiple?: boolean; max?: number }) {
  const sel = multiple ? (value ?? []) : [value];
  return <div className="flex flex-wrap gap-2">{options.map((o) => {
    const on = sel.includes(o.value);
    return <button type="button" key={String(o.value)} onClick={() => {
      if (!multiple) return onChange(o.value);
      if (on) onChange(sel.filter((x: any) => x !== o.value)); else if (!max || sel.length < max) onChange([...sel, o.value]);
    }} className={cx('chip', on && 'chip-on')}>{o.icon && <I n={o.icon} />}{o.label}{on && multiple && <I n="check" className="text-xs" />}</button>;
  })}</div>;
}

/** Cloudflare Turnstile widget (only when enabled in Superadmin). */
/** Cloudflare bot check. `onToken` puts the one-time token into the form (Inertia forms don't read hidden DOM inputs). */
export function Turnstile({ siteKey, onToken, resetKey }: { siteKey?: string | null; onToken?: (t: string) => void; resetKey?: any }) {
  const ref = useRef<HTMLDivElement>(null);
  const id = useRef<any>(null);
  useEffect(() => { if (id.current != null && resetKey) { (window as any).turnstile?.reset(id.current); onToken?.(''); } }, [resetKey]);
  useEffect(() => {
    if (!siteKey || !ref.current) return;
    const render = () => { id.current = (window as any).turnstile?.render(ref.current, { sitekey: siteKey, theme: document.documentElement.dataset.theme === 'light' ? 'light' : 'dark',
      callback: (tk: string) => onToken?.(tk), 'expired-callback': () => onToken?.('') }); };
    if ((window as any).turnstile) { render(); return; }
    const s = document.createElement('script'); s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js'; s.async = true; s.onload = render; document.head.appendChild(s);
  }, [siteKey]);
  return siteKey ? <div ref={ref} className="my-2" /> : null;
}

export function useCountdown(target?: string | null) {
  const [now, setNow] = useState(() => Date.now());
  useEffect(() => { if (!target) return; const i = setInterval(() => setNow(Date.now()), 1000); return () => clearInterval(i); }, [target]);
  const ms = target ? Math.max(0, new Date(target).getTime() - now) : 0;
  return { done: !!target && ms === 0, d: Math.floor(ms / 864e5), h: Math.floor((ms / 36e5) % 24), m: Math.floor((ms / 6e4) % 60), s: Math.floor((ms / 1e3) % 60) };
}

export function Countdown({ to, className }: { to: string; className?: string }) {
  const c = useCountdown(to);
  const cell = (v: number, l: string) => <div className="text-center"><div className="font-display text-3xl sm:text-5xl font-bold tabular-nums leading-none">{String(v).padStart(2, '0')}</div><div className="text-xs text-muted mt-1.5">{l}</div></div>;
  return <div className={cx('flex gap-4 sm:gap-7', className)}>{cell(c.d, 'days')}{cell(c.h, 'hours')}{cell(c.m, 'min')}{cell(c.s, 'sec')}</div>;
}
