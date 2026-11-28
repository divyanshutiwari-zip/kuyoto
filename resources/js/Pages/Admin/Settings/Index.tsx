import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { ImageField } from '@/Components/admin/MediaPicker';
import RichEditor from '@/Components/RichEditor';
import { Button, Card, Field, I, Input, PageHeader, Select, Textarea, Title, Toggle } from '@/Components/ui';
import { cx } from '@/lib/format';
import { r } from '@/lib/route';

export default function SettingsIndex({ group, groups, settings, canEdit }: any) {
  const init = Object.fromEntries(settings.map((s: any) => [s.key, s.type === 'list' ? (s.value || []).join('\n') : s.type === 'image' ? s.value?.path ?? '' : s.value]));
  const f = useForm<any>({ values: init });
  const [q, setQ] = useState('');
  const set = (k: string, v: any) => f.setData('values', { ...f.data.values, [k]: v });
  const submit = (e: any) => { e.preventDefault(); f.transform((d: any) => ({ values: Object.fromEntries(Object.entries(d.values).map(([k, v]: any) => { const s = settings.find((x: any) => x.key === k); return [k, s?.type === 'list' ? String(v).split('\n').map((x) => x.trim()).filter(Boolean) : v]; })) }));
    f.put(r('admin.settings.update', { group }), { preserveScroll: true }); };
  const list = settings.filter((s: any) => !q || (s.label + s.key + (s.help ?? '')).toLowerCase().includes(q.toLowerCase()));
  const cur = groups.find((g: any) => g.key === group);
  return <>
    <Title>Settings</Title>
    <PageHeader title="Settings" sub="Every business rule lives here. Changes apply instantly and are kept in history." actions={<><Button variant="ghost" href={r('admin.settings.history')} icon="clock-rotate-left" size="sm">History</Button><Button variant="ghost" href={r('admin.flags')} icon="toggle-on" size="sm">Feature flags</Button></>} />
    <div className="grid gap-6 lg:grid-cols-[220px_1fr]">
      <nav className="lg:sticky lg:top-20 self-start scroll-x lg:block gap-1 lg:space-y-0.5">{groups.map((g: any) => <Link key={g.key} href={r('admin.settings', { group: g.key })} className={cx('shrink-0 flex items-center gap-2.5 rounded-xs px-3 h-9 text-sm', g.key === group ? 'bg-brand/10 text-brandink font-semibold' : 'hover:bg-surface2 text-ink/80')}><I n={g.icon} className="w-4 text-xs" />{g.label}</Link>)}</nav>
      <form onSubmit={submit} className="min-w-0">
        <div className="flex items-center justify-between gap-3 mb-4"><h2 className="font-display text-xl font-bold">{cur?.label}</h2><Input value={q} onChange={(e: any) => setQ(e.target.value)} placeholder="Filter settings" className="h-9 max-w-xs" /></div>
        <Card className="divide-y divide-line" pad={false}>{list.map((s: any) => <div key={s.id} id={s.key} className="grid gap-3 p-5 md:grid-cols-[1fr_1.2fr] items-start">
          <div><div className="font-medium">{s.label}</div>{s.help && <p className="text-sm text-muted mt-0.5">{s.help}</p>}<code className="text-[11px] text-muted/70">{group}.{s.key}</code></div>
          <div>{renderInput(s, f.data.values[s.key], (v: any) => set(s.key, v), !canEdit)}{f.errors['values.' + s.key] && <p className="field-error">{f.errors['values.' + s.key]}</p>}</div>
        </div>)}</Card>
        {canEdit && <div className="sticky bottom-0 mt-4 flex justify-end rounded-md border border-line bg-elevated/95 backdrop-blur p-3"><Button type="submit" loading={f.processing} icon="check" disabled={!f.isDirty}>Save {cur?.label}</Button></div>}
      </form>
    </div>
  </>;
}

function renderInput(s: any, v: any, set: (v: any) => void, disabled: boolean) {
  const opts = Array.isArray(s.options) ? s.options : Object.entries(s.options || {}).map(([value, label]) => ({ value, label }));
  switch (s.type) {
    case 'secret': return <Input type="password" autoComplete="new-password" value={v ?? ''} onChange={(e: any) => set(e.target.value)} disabled={disabled} placeholder={s.has_value ? '•••••••• saved — leave blank to keep' : 'Paste here'} />;
    case 'bool': return <Toggle checked={!!v} onChange={set} disabled={disabled} label={v ? 'On' : 'Off'} />;
    case 'int': case 'float': return <Input type="number" value={v ?? ''} onChange={(e: any) => set(e.target.value)} disabled={disabled} />;
    case 'money': return <Input type="number" step="0.01" prefix="₹" value={v ?? ''} onChange={(e: any) => set(e.target.value)} disabled={disabled} />;
    case 'percent': return <Input type="number" step="0.01" suffix="%" value={v ?? ''} onChange={(e: any) => set(e.target.value)} disabled={disabled} />;
    case 'select': return <Select value={v ?? ''} onChange={(e: any) => set(e.target.value)} options={opts} disabled={disabled} />;
    case 'text': return <Textarea rows={3} value={v ?? ''} onChange={(e: any) => set(e.target.value)} disabled={disabled} />;
    case 'list': return <Textarea rows={4} value={v ?? ''} onChange={(e: any) => set(e.target.value)} disabled={disabled} placeholder="One per line" />;
    case 'json': case 'matrix': case 'code': return <Textarea rows={6} className="font-mono text-xs" value={v ?? ''} onChange={(e: any) => set(e.target.value)} disabled={disabled} />;
    case 'html': return <RichEditor value={v ?? ''} onChange={set} minimal />;
    case 'image': return <ImageField value={v || null} onChange={(p) => set(p ?? '')} aspect="aspect-[3/1]" />;
    case 'color': return <div className="flex gap-2"><input type="color" value={v || '#5BE584'} onChange={(e) => set(e.target.value)} className="h-11 w-14 rounded-sm border border-line" disabled={disabled} /><Input value={v ?? ''} onChange={(e: any) => set(e.target.value)} disabled={disabled} /></div>;
    default: return <Input type={s.type === 'email' ? 'email' : s.type === 'url' ? 'url' : 'text'} value={v ?? ''} onChange={(e: any) => set(e.target.value)} disabled={disabled} />;
  }
}
