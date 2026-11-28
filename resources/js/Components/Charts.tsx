import { useMemo, useState } from 'react';
import { cx } from '@/lib/format';

/** Tiny dependency-free SVG charts (theme-aware via CSS variables). */
export function LineChart({ data, height = 180, format = (v: number) => String(v), className, tone = 'brand', area = true }: { data: { label: string; value: number }[]; height?: number; format?: (v: number) => string; className?: string; tone?: string; area?: boolean }) {
  const [hover, setHover] = useState<number | null>(null);
  const w = 600, h = height, pad = 8;
  const max = Math.max(1, ...data.map((d) => d.value));
  const pts = data.map((d, i) => [pad + (i * (w - pad * 2)) / Math.max(1, data.length - 1), h - pad - (d.value / max) * (h - pad * 2 - 16)] as const);
  const path = pts.map((p, i) => (i ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1)).join(' ');
  if (!data.length) return <div className={cx('grid place-items-center text-sm text-muted', className)} style={{ height }}>No data yet</div>;
  return <div className={cx('relative', className)}>
    <svg viewBox={`0 0 ${w} ${h}`} className="w-full" style={{ height }} preserveAspectRatio="none" onMouseLeave={() => setHover(null)}
      onMouseMove={(e) => { const r = (e.currentTarget as SVGElement).getBoundingClientRect(); setHover(Math.round(((e.clientX - r.left) / r.width) * (data.length - 1))); }}>
      <defs><linearGradient id={`g-${tone}`} x1="0" x2="0" y1="0" y2="1"><stop offset="0" stopColor={`rgb(var(--${tone}))`} stopOpacity=".28" /><stop offset="1" stopColor={`rgb(var(--${tone}))`} stopOpacity="0" /></linearGradient></defs>
      {[0.25, 0.5, 0.75].map((f) => <line key={f} x1="0" x2={w} y1={h * f} y2={h * f} stroke="rgb(var(--border))" strokeDasharray="3 5" vectorEffect="non-scaling-stroke" />)}
      {area && <path d={`${path} L ${pts[pts.length - 1][0]} ${h} L ${pts[0][0]} ${h} Z`} fill={`url(#g-${tone})`} />}
      <path d={path} fill="none" stroke={`rgb(var(--${tone}))`} strokeWidth="2.5" vectorEffect="non-scaling-stroke" strokeLinejoin="round" strokeLinecap="round" />
      {hover !== null && pts[hover] && <line x1={pts[hover][0]} x2={pts[hover][0]} y1="0" y2={h} stroke="rgb(var(--border-strong))" vectorEffect="non-scaling-stroke" />}
    </svg>
    {hover !== null && data[hover] && <div className="absolute top-1 pointer-events-none rounded-sm bg-elevated border border-line px-2.5 py-1.5 text-xs shadow-md" style={{ left: `clamp(0px, calc(${(hover / Math.max(1, data.length - 1)) * 100}% - 50px), calc(100% - 110px))` }}>
      <div className="text-muted">{data[hover].label}</div><div className="font-semibold tabular-nums">{format(data[hover].value)}</div></div>}
  </div>;
}

export function BarList({ items, format = (v: number) => String(v), tone = 'brand', className }: { items: { label: string; value: number; hint?: string }[]; format?: (v: number) => string; tone?: string; className?: string }) {
  const max = Math.max(1, ...items.map((i) => i.value));
  if (!items.length) return <p className="text-sm text-muted py-6 text-center">No data yet</p>;
  return <ul className={cx('space-y-2.5', className)}>{items.map((i, k) => <li key={k}>
    <div className="flex justify-between text-sm mb-1"><span className="truncate">{i.label}</span><span className="tabular-nums text-muted ml-3">{format(i.value)}{i.hint && <span className="ml-2 text-xs">{i.hint}</span>}</span></div>
    <div className="h-2 rounded-full bg-surface2"><div className={`h-full rounded-full bg-${tone}`} style={{ width: (i.value / max) * 100 + '%' }} /></div>
  </li>)}</ul>;
}

export function Bars({ data, height = 160, format = (v: number) => String(v), tone = 'brand', className }: { data: { label: string; value: number; value2?: number }[]; height?: number; format?: (v: number) => string; tone?: string; className?: string }) {
  const max = useMemo(() => Math.max(1, ...data.map((d) => Math.max(d.value, d.value2 ?? 0))), [data]);
  return <div className={cx('flex items-end gap-1.5', className)} style={{ height }}>
    {data.map((d, i) => <div key={i} className="group flex-1 flex flex-col items-center justify-end h-full min-w-0" title={`${d.label}: ${format(d.value)}`}>
      <div className="w-full flex items-end gap-0.5 h-[calc(100%-18px)]">
        <div className={`flex-1 rounded-t-xs bg-${tone} group-hover:opacity-80 transition`} style={{ height: (d.value / max) * 100 + '%', minHeight: d.value ? 3 : 0 }} />
        {d.value2 !== undefined && <div className="flex-1 rounded-t-xs bg-pop/80" style={{ height: (d.value2 / max) * 100 + '%', minHeight: d.value2 ? 3 : 0 }} />}
      </div>
      <span className="text-[10px] text-muted mt-1 truncate w-full text-center">{d.label}</span>
    </div>)}
  </div>;
}

export function Donut({ parts, size = 140, label }: { parts: { label: string; value: number; tone: string }[]; size?: number; label?: string }) {
  const total = parts.reduce((s, p) => s + p.value, 0) || 1;
  let acc = 0;
  const r = 42, c = 2 * Math.PI * r;
  return <div className="flex items-center gap-5">
    <svg width={size} height={size} viewBox="0 0 100 100" className="-rotate-90 shrink-0">
      <circle cx="50" cy="50" r={r} fill="none" stroke="rgb(var(--surface-2))" strokeWidth="12" />
      {parts.map((p, i) => { const len = (p.value / total) * c; const el = <circle key={i} cx="50" cy="50" r={r} fill="none" stroke={`rgb(var(--${p.tone}))`} strokeWidth="12" strokeDasharray={`${len} ${c - len}`} strokeDashoffset={-acc} />; acc += len; return el; })}
    </svg>
    <ul className="space-y-1.5 text-sm">{label && <li className="text-muted text-xs mb-1">{label}</li>}{parts.map((p) => <li key={p.label} className="flex items-center gap-2"><span className={`size-2.5 rounded-full bg-${p.tone}`} />{p.label}<span className="text-muted tabular-nums">{Math.round((p.value / total) * 100)}%</span></li>)}</ul>
  </div>;
}

/** Fill missing days with zero for {date: value} maps. */
export function daySeries(map: Record<string, number> | any[] | null | undefined, days = 30) {
  const m: Record<string, number> = Array.isArray(map) ? Object.fromEntries(map.map((x: any) => [x.d ?? x.date ?? x.label, Number(x.v ?? x.value ?? 0)])) : (map || {});
  const out = [];
  for (let i = days - 1; i >= 0; i--) {
    const d = new Date(Date.now() - i * 864e5).toISOString().slice(0, 10);
    out.push({ label: new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' }), value: Number(m[d] ?? 0) });
  }
  return out;
}
