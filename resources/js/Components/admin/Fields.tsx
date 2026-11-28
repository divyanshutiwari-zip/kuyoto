import { useEffect, useState } from 'react';
import { Check, Field, I, Input, Select, Textarea, Toggle } from '../ui';
import { TagInput } from '../forms';
import RichEditor from '../RichEditor';
import { ImageField } from './MediaPicker';
import { api } from '@/lib/http';
import { r } from '@/lib/route';
import { cx } from '@/lib/format';

/** Locale tabs for translatable fields. */
export function LocaleTabs({ locales, value, onChange }: { locales: Record<string, string>; value: string; onChange: (l: string) => void }) {
  return <div className="inline-flex rounded-full bg-surface2 p-0.5 text-xs">{Object.entries(locales).map(([k, l]) => <button key={k} type="button" onClick={() => onChange(k)} className={cx('px-2.5 h-6 rounded-full font-medium', value === k ? 'bg-bg shadow-sm' : 'text-muted')}>{k === 'en' ? 'EN' : l}</button>)}</div>;
}

export function RelationSelect({ endpoint, value, onChange }: { endpoint: string; value: any; onChange: (v: any) => void }) {
  const [q, setQ] = useState('');
  const [opts, setOpts] = useState<any[]>([]);
  const [label, setLabel] = useState('');
  const [open, setOpen] = useState(false);
  useEffect(() => { if (value && !label) api(r('admin.lookup', { type: endpoint }) + '?id=' + value).then((d) => setLabel(d.options[0]?.label ?? '#' + value)).catch(() => {}); }, [value]);
  useEffect(() => { if (!open) return; const h = setTimeout(() => api(r('admin.lookup', { type: endpoint }) + '?q=' + encodeURIComponent(q)).then((d) => setOpts(d.options)).catch(() => {}), 200); return () => clearTimeout(h); }, [q, open]);
  return <div className="relative">
    <Input value={open ? q : label} placeholder="Search…" onFocus={() => setOpen(true)} onBlur={() => setTimeout(() => setOpen(false), 150)} onChange={(e: any) => setQ(e.target.value)} />
    {value && <button type="button" className="absolute right-2 top-1/2 -translate-y-1/2 text-muted" onClick={() => { onChange(null); setLabel(''); }} aria-label="Clear"><I n="xmark" /></button>}
    {open && opts.length > 0 && <ul className="absolute z-sheet mt-1 w-full max-h-64 overflow-auto rounded-md border border-line bg-elevated p-1 shadow-lg">{opts.map((o) => <li key={o.value}><button type="button" onMouseDown={() => { onChange(o.value); setLabel(o.label); setOpen(false); }} className="w-full text-left text-sm rounded-sm px-3 py-2 hover:bg-surface2">{o.label}</button></li>)}</ul>}
  </div>;
}

const ICONS = ['star', 'store', 'utensils', 'shirt', 'dumbbell', 'graduation-cap', 'camera', 'music', 'gamepad', 'plane', 'heart', 'baby', 'paw', 'car', 'mobile-screen', 'spa', 'gem', 'house', 'leaf', 'masks-theater', 'futbol', 'book', 'briefcase', 'film', 'mug-hot', 'cake-candles', 'scissors', 'laptop-code', 'wand-magic-sparkles', 'location-dot'];

/** Renders one admin field definition from the PHP Resource schema. */
export function AdminField({ f, value, onChange, error, locales, values, set }: { f: any; value: any; onChange: (v: any) => void; error?: string; locales: Record<string, string>; values?: any; set?: any }) {
  const [loc, setLoc] = useState('en');
  if (f.show_if && values && values[f.show_if[0]] !== f.show_if[1]) return null;
  const trans = ['trans', 'trans_area', 'trans_html'].includes(f.type);
  const label = <span className="flex items-center justify-between gap-2 w-full">{f.label}{trans && <LocaleTabs locales={locales} value={loc} onChange={setLoc} />}</span>;
  const tv = trans ? (value?.[loc] ?? '') : null;
  const setT = (v: string) => onChange({ ...(value || {}), [loc]: v });
  const col = { half: 'sm:col-span-1', third: 'lg:col-span-1', sixth: '' }[f.col as string] ?? 'sm:col-span-2 lg:col-span-3';
  const input = (() => {
    switch (f.type) {
      case 'readonly': return <pre className="input h-auto py-2.5 whitespace-pre-wrap text-sm font-mono bg-surface2">{String(value ?? '—')}</pre>;
      case 'textarea': return <Textarea rows={f.rows ?? 4} value={value ?? ''} onChange={(e: any) => onChange(e.target.value)} />;
      case 'html': return <RichEditor value={value ?? ''} onChange={onChange} />;
      case 'trans': return <Input value={tv} onChange={(e: any) => setT(e.target.value)} lang={loc} />;
      case 'trans_area': return <Textarea rows={4} value={tv} onChange={(e: any) => setT(e.target.value)} lang={loc} />;
      case 'trans_html': return <RichEditor key={loc} value={tv} onChange={setT} />;
      case 'number': return <Input type="number" value={value ?? ''} onChange={(e: any) => onChange(e.target.value)} />;
      case 'money': return <Input type="number" step="0.01" prefix="₹" value={value ?? ''} onChange={(e: any) => onChange(e.target.value)} />;
      case 'percent': return <Input type="number" step="0.01" suffix="%" value={value ?? ''} onChange={(e: any) => onChange(e.target.value)} />;
      case 'bool': return <Toggle checked={!!value} onChange={onChange} label={f.label} help={f.help} />;
      case 'select': return <Select value={value ?? ''} onChange={(e: any) => onChange(e.target.value)} options={f.options} placeholder={f.rules?.includes?.('required') ? undefined : '—'} />;
      case 'multiselect': return <div className="flex flex-wrap gap-3">{f.options.map((o: any) => <Check key={o.value} checked={(value || []).includes(o.value)} onChange={(v: boolean) => onChange(v ? [...(value || []), o.value] : (value || []).filter((x: any) => x !== o.value))} label={o.label} />)}</div>;
      case 'date': return <Input type="date" value={value ?? ''} onChange={(e: any) => onChange(e.target.value)} />;
      case 'datetime': return <Input type="datetime-local" value={value ?? ''} onChange={(e: any) => onChange(e.target.value)} />;
      case 'json': case 'keyvalue': return <Textarea rows={8} className="font-mono text-sm" value={value ?? ''} onChange={(e: any) => onChange(e.target.value)} />;
      case 'image': return <ImageField value={value} onChange={(p) => onChange(p)} />;
      case 'url': return <Input type="url" value={value ?? ''} onChange={(e: any) => onChange(e.target.value)} placeholder="https://" />;
      case 'email': return <Input type="email" value={value ?? ''} onChange={(e: any) => onChange(e.target.value)} />;
      case 'color': return <div className="flex gap-2"><input type="color" value={value || '#5BE584'} onChange={(e) => onChange(e.target.value)} className="h-11 w-14 rounded-sm border border-line bg-bg" /><Input value={value ?? ''} onChange={(e: any) => onChange(e.target.value)} placeholder="#5BE584" /></div>;
      case 'tags': return <TagInput value={value || []} onChange={onChange} />;
      case 'relation': return <RelationSelect endpoint={f.endpoint} value={value} onChange={onChange} />;
      case 'icon': return <div><Input value={value ?? ''} onChange={(e: any) => onChange(e.target.value)} prefix={value ? <I n={value} /> : undefined} />
        <div className="flex flex-wrap gap-1 mt-2">{ICONS.map((ic) => <button type="button" key={ic} onClick={() => onChange('fa-' + ic)} className={cx('size-8 grid place-items-center rounded-xs text-sm', value === 'fa-' + ic ? 'bg-brand text-onbrand' : 'bg-surface2 hover:bg-line')} title={ic}><I n={ic} /></button>)}</div></div>;
      case 'formfields': return <FormFieldsEditor value={value || []} onChange={onChange} />;
      default: return <Input value={value ?? ''} onChange={(e: any) => onChange(f.upper ? e.target.value.toUpperCase() : e.target.value)} />;
    }
  })();
  if (f.type === 'bool') return <div className={col}>{input}{error && <p className="field-error">{error}</p>}</div>;
  return <Field label={label} error={error} help={f.help} className={col}>{input}</Field>;
}

function FormFieldsEditor({ value, onChange }: { value: any[]; onChange: (v: any[]) => void }) {
  const set = (i: number, k: string, v: any) => onChange(value.map((x, j) => j === i ? { ...x, [k]: v } : x));
  return <div className="space-y-2">{value.map((x, i) => <div key={i} className="grid grid-cols-[1fr_130px_1fr_auto_auto] gap-2 items-center">
    <Input value={x.label} onChange={(e: any) => set(i, 'label', e.target.value)} placeholder="Label" />
    <Select value={x.type} onChange={(e: any) => set(i, 'type', e.target.value)} options={['text', 'email', 'tel', 'textarea', 'select', 'checkbox', 'number']} />
    <Input value={x.options ?? ''} onChange={(e: any) => set(i, 'options', e.target.value)} placeholder="Options (comma)" disabled={x.type !== 'select'} />
    <Check checked={x.required} onChange={(v: boolean) => set(i, 'required', v)} label="Req." />
    <button type="button" className="btn-icon" onClick={() => onChange(value.filter((_, j) => j !== i))} aria-label="Remove"><I n="trash" /></button></div>)}
    <button type="button" className="btn btn-soft btn-sm" onClick={() => onChange([...value, { label: '', type: 'text', required: false, options: '' }])}><I n="plus" />Add field</button></div>;
}
