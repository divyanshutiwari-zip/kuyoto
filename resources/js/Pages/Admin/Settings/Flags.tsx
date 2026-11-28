import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Button, Card, Check, Field, I, Input, PageHeader, Title, Toggle } from '@/Components/ui';
import { r } from '@/lib/route';

export default function Flags({ flags, plans, cities, canEdit }: any) {
  const norm = (v: any) => typeof v === 'object' && v !== null ? { enabled: !!v.enabled, plans: v.plans ?? [], cities: v.cities ?? [], starts_at: v.starts_at ?? '', ends_at: v.ends_at ?? '' } : { enabled: !!v, plans: [], cities: [], starts_at: '', ends_at: '' };
  const f = useForm<any>({ flags: Object.fromEntries(flags.map((x: any) => [x.key, norm(x.value)])) });
  const [open, setOpen] = useState<string | null>(null);
  const set = (k: string, patch: any) => f.setData('flags', { ...f.data.flags, [k]: { ...f.data.flags[k], ...patch } });
  return <>
    <Title>Feature flags</Title>
    <PageHeader back={r('admin.settings')} title="Feature flags" sub="Turn features on for everyone, or only for some plans, cities or dates." actions={canEdit && <Button loading={f.processing} onClick={() => f.put(r('admin.flags.update'), { preserveScroll: true })}>Save flags</Button>} />
    <Card className="divide-y divide-line" pad={false}>{flags.map((x: any) => { const v = f.data.flags[x.key]; const scoped = v.plans.length || v.cities.length || v.starts_at || v.ends_at;
      return <div key={x.key} className="p-5">
        <div className="flex items-start gap-4"><Toggle checked={v.enabled} onChange={(e) => set(x.key, { enabled: e })} disabled={!canEdit} /><div className="flex-1"><div className="font-medium">{x.label}</div>{x.help && <p className="text-sm text-muted">{x.help}</p>}<code className="text-[11px] text-muted/70">{x.key}</code>
          {scoped ? <div className="text-xs text-accent mt-1"><I n="filter" /> Limited{v.plans.length ? ` · ${v.plans.length} plan(s)` : ''}{v.cities.length ? ` · ${v.cities.length} city(s)` : ''}{v.starts_at ? ` · from ${v.starts_at.slice(0, 10)}` : ''}</div> : null}</div>
          <Button size="sm" variant="ghost" onClick={() => setOpen(open === x.key ? null : x.key)}>{open === x.key ? 'Close' : 'Limit'}</Button></div>
        {open === x.key && <div className="mt-4 ml-14 grid gap-4 sm:grid-cols-2">
          <Field label="Only for plans" help="Empty = all plans"><div className="flex flex-wrap gap-3">{plans.map((p: any) => <Check key={p.value} checked={v.plans.includes(p.value)} onChange={(c: boolean) => set(x.key, { plans: c ? [...v.plans, p.value] : v.plans.filter((y: any) => y !== p.value) })} label={p.label} />)}</div></Field>
          <Field label="Only in cities" help="Empty = all cities"><select multiple value={v.cities.map(String)} onChange={(e) => set(x.key, { cities: Array.from(e.target.selectedOptions).map((o) => Number(o.value)) })} className="input h-32">{cities.map((c: any) => <option key={c.value} value={c.value}>{c.label}</option>)}</select></Field>
          <Field label="Starts"><Input type="datetime-local" value={v.starts_at} onChange={(e: any) => set(x.key, { starts_at: e.target.value })} /></Field>
          <Field label="Ends"><Input type="datetime-local" value={v.ends_at} onChange={(e: any) => set(x.key, { ends_at: e.target.value })} /></Field>
        </div>}
      </div>; })}</Card>
  </>;
}
