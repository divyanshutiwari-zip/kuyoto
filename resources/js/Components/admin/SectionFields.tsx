import { useState } from 'react';
import { Field, I, Input, Select, Textarea, Toggle } from '../ui';
import RichEditor from '../RichEditor';
import { ImageField, MediaPicker } from './MediaPicker';
import { cx } from '@/lib/format';

const TRANSLATABLE = ['text', 'textarea', 'richtext', 'lines', 'button', 'repeater'];

/**
 * Renders a CMS SectionRegistry schema. In a non-English locale only text fields are editable;
 * layout/images/toggles are shared across languages and shown read-only with the English value.
 */
export function SchemaFields({ schema, value, onChange, base, locale }: { schema: Record<string, any>; value: any; onChange: (v: any) => void; base?: any; locale: string }) {
  const set = (k: string, v: any) => onChange({ ...(value || {}), [k]: v });
  return <div className="space-y-4">{Object.entries(schema).map(([k, f]) => {
    const shared = locale !== 'en' && !TRANSLATABLE.includes(f.type);
    if (shared) return <Field key={k} label={<span className="flex items-center gap-2">{f.label}<span className="badge badge-muted">all languages</span></span>}><div className="text-xs text-muted truncate">{fmt(base?.[k])}</div></Field>;
    return <SchemaField key={k} k={k} f={f} v={value?.[k]} set={(v) => set(k, v)} base={base?.[k]} locale={locale} />;
  })}</div>;
}

const fmt = (v: any) => v === true ? 'On' : v === false ? 'Off' : typeof v === 'object' ? (Array.isArray(v) ? `${v.length} item(s)` : JSON.stringify(v)) : String(v ?? '—');

function SchemaField({ k, f, v, set, base, locale }: { k: string; f: any; v: any; set: (v: any) => void; base: any; locale: string }) {
  const ph = locale !== 'en' && typeof base === 'string' ? base : undefined;
  switch (f.type) {
    case 'textarea': return <Field label={f.label}><Textarea rows={3} value={v ?? ''} onChange={(e: any) => set(e.target.value)} placeholder={ph} /></Field>;
    case 'richtext': return <Field label={f.label}><RichEditor value={v ?? ''} onChange={set} /></Field>;
    case 'lines': return <Field label={f.label} help="One per line"><Textarea rows={4} value={Array.isArray(v) ? v.join('\n') : v ?? ''} onChange={(e: any) => set(e.target.value.split('\n'))} placeholder={Array.isArray(base) ? base.join('\n') : undefined} /></Field>;
    case 'toggle': return <Toggle checked={!!v} onChange={set} label={f.label} />;
    case 'number': return <Field label={f.label}>{f.min !== undefined && f.max !== undefined && f.max - f.min <= 100
      ? <div className="flex items-center gap-3"><input type="range" min={f.min} max={f.max} value={v ?? f.min} onChange={(e) => set(Number(e.target.value))} className="flex-1 accent-[rgb(var(--brand))]" /><span className="w-10 text-right tabular-nums text-sm">{v}</span></div>
      : <Input type="number" min={f.min} max={f.max} value={v ?? ''} onChange={(e: any) => set(e.target.value === '' ? null : Number(e.target.value))} />}</Field>;
    case 'select': return <Field label={f.label}><Select value={v ?? ''} onChange={(e: any) => set(e.target.value)} options={f.options} /></Field>;
    case 'url': return <Field label={f.label}><Input value={v ?? ''} onChange={(e: any) => set(e.target.value)} placeholder="https:// or /page" /></Field>;
    case 'image': return <Field label={f.label}><ImageField value={v} onChange={(p) => set(p ?? '')} /></Field>;
    case 'color': return <Field label={f.label}><div className="flex gap-2"><input type="color" value={v || '#5BE584'} onChange={(e) => set(e.target.value)} className="h-10 w-12 rounded-sm border border-line" /><Input value={v ?? ''} onChange={(e: any) => set(e.target.value)} /></div></Field>;
    case 'date': return <Field label={f.label}><Input type="datetime-local" value={v ? String(v).slice(0, 16) : ''} onChange={(e: any) => set(e.target.value)} /></Field>;
    case 'button': return <Field label={f.label}><div className={cx('grid gap-2', locale === 'en' ? 'grid-cols-[1fr_1fr_110px]' : 'grid-cols-1')}>
      <Input value={v?.label ?? ''} onChange={(e: any) => set({ ...(v || {}), label: e.target.value })} placeholder={locale !== 'en' ? base?.label : 'Label'} />
      {locale === 'en' && <><Input value={v?.url ?? ''} onChange={(e: any) => set({ ...(v || {}), url: e.target.value })} placeholder="/link" /><Select value={v?.style ?? 'primary'} onChange={(e: any) => set({ ...(v || {}), style: e.target.value })} options={['primary', 'outline', 'ghost', 'link']} /></>}
    </div></Field>;
    case 'repeater': return <Repeater f={f} v={Array.isArray(v) ? v : []} set={set} base={Array.isArray(base) ? base : []} locale={locale} />;
    default: return <Field label={f.label}><Input value={v ?? ''} onChange={(e: any) => set(e.target.value)} placeholder={ph} /></Field>;
  }
}

function Repeater({ f, v, set, base, locale }: any) {
  const [open, setOpen] = useState<number | null>(null);
  const rows = locale === 'en' ? v : base.map((_: any, i: number) => v[i] ?? {});
  const move = (i: number, d: number) => { const j = i + d; if (j < 0 || j >= rows.length) return; const n = [...rows]; [n[i], n[j]] = [n[j], n[i]]; set(n); };
  const blank = () => Object.fromEntries(Object.entries(f.fields).map(([k, x]: any) => [k, x.type === 'toggle' ? false : x.type === 'lines' ? [] : x.type === 'button' ? { label: '', url: '', style: 'primary' } : '']));
  const title = (row: any, i: number) => String(row?.title || row?.name || row?.q || row?.label || row?.feature || row?.brand || row?.perk || base[i]?.title || base[i]?.name || base[i]?.q || `Item ${i + 1}`);
  return <div>
    <div className="field-label">{f.label} <span className="text-muted font-normal">({rows.length})</span></div>
    <ul className="space-y-1.5">{rows.map((row: any, i: number) => <li key={i} className="rounded-sm border border-line">
      <div className="flex items-center gap-1 px-2"><button type="button" onClick={() => setOpen(open === i ? null : i)} className="flex-1 flex items-center gap-2 py-2 text-left text-sm min-w-0"><I n={open === i ? 'chevron-down' : 'chevron-right'} className="text-[10px] text-muted" /><span className="truncate">{title(row, i)}</span></button>
        {locale === 'en' && <><button type="button" className="btn-icon size-7 text-[11px]" onClick={() => move(i, -1)} aria-label="Up"><I n="arrow-up" /></button><button type="button" className="btn-icon size-7 text-[11px]" onClick={() => move(i, 1)} aria-label="Down"><I n="arrow-down" /></button>
          <button type="button" className="btn-icon size-7 text-[11px] text-danger" onClick={() => set(rows.filter((_: any, j: number) => j !== i))} aria-label="Remove"><I n="trash" /></button></>}</div>
      {open === i && <div className="border-t border-line p-3"><SchemaFields schema={f.fields} value={row} onChange={(nv) => set(rows.map((x: any, j: number) => j === i ? nv : x))} base={base[i]} locale={locale} /></div>}
    </li>)}</ul>
    {locale === 'en' && <button type="button" onClick={() => { set([...rows, blank()]); setOpen(rows.length); }} className="btn btn-soft btn-sm mt-2"><I n="plus" />Add</button>}
  </div>;
}

export { MediaPicker };
