import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Button, Card, Field, Input, PageHeader, Segmented, Select, Title } from '@/Components/ui';
import { r } from '@/lib/route';

const hexToRgb = (h: string) => { const n = parseInt((h || '#000000').slice(1), 16); return `${(n >> 16) & 255} ${(n >> 8) & 255} ${n & 255}`; };

export default function ThemeEdit({ theme, colorTokens, sharedTokens }: any) {
  const f = useForm<any>({ name: theme.name, default_mode: theme.default_mode, starts_at: theme.starts_at ?? '', ends_at: theme.ends_at ?? '', tokens_light: theme.tokens_light ?? {}, tokens_dark: theme.tokens_dark ?? {}, tokens_shared: theme.tokens_shared ?? {} });
  const [mode, setMode] = useState<'tokens_dark' | 'tokens_light'>('tokens_dark');
  const tk = f.data[mode];
  const style: any = Object.fromEntries(Object.entries(tk).map(([k, v]: any) => ['--' + k, hexToRgb(v)]));
  return <>
    <Title>{theme.name}</Title>
    <PageHeader back={r('admin.themes')} title={theme.name} actions={<><Button variant="ghost" onClick={() => router.post(r('admin.themes.activate', { theme: theme.id }))}>Make live</Button><Button loading={f.processing} onClick={() => f.put(r('admin.themes.update', { theme: theme.id }), { preserveScroll: true })}>Save</Button></>} />
    <div className="grid gap-6 lg:grid-cols-[1fr_1fr]">
      <div className="space-y-4">
        <Card className="grid gap-4 sm:grid-cols-2"><Field label="Name"><Input value={f.data.name} onChange={(e: any) => f.setData('name', e.target.value)} /></Field>
          <Field label="Default mode"><Select value={f.data.default_mode} onChange={(e: any) => f.setData('default_mode', e.target.value)} options={['dark', 'light', 'system']} /></Field>
          <Field label="Auto-start (festive)" optional><Input type="datetime-local" value={f.data.starts_at} onChange={(e: any) => f.setData('starts_at', e.target.value)} /></Field>
          <Field label="Auto-end" optional><Input type="datetime-local" value={f.data.ends_at} onChange={(e: any) => f.setData('ends_at', e.target.value)} /></Field></Card>
        <Card><div className="flex justify-between items-center mb-4"><h2 className="font-display font-bold">Colours</h2><Segmented value={mode} onChange={(v) => setMode(v as any)} options={[{ value: 'tokens_dark', label: 'Dark' }, { value: 'tokens_light', label: 'Light' }]} /></div>
          <div className="grid grid-cols-2 sm:grid-cols-3 gap-3">{colorTokens.map((k: string) => <label key={k} className="flex items-center gap-2 text-sm"><input type="color" value={tk[k] || '#000000'} onChange={(e) => f.setData(mode, { ...tk, [k]: e.target.value })} className="h-9 w-10 rounded-xs border border-line shrink-0" /><span className="truncate">{k}</span></label>)}</div>
          {f.errors && Object.keys(f.errors).length > 0 && <p className="field-error mt-2">Some colours are invalid (use #RRGGBB).</p>}</Card>
        <Card><h2 className="font-display font-bold mb-4">Type, radius & shadows</h2><div className="grid sm:grid-cols-2 gap-3">{sharedTokens.map((k: string) => <Field key={k} label={k}><Input value={f.data.tokens_shared[k] ?? ''} onChange={(e: any) => f.setData('tokens_shared', { ...f.data.tokens_shared, [k]: e.target.value })} placeholder="inherit" /></Field>)}</div></Card>
      </div>
      <div className="lg:sticky lg:top-20 self-start"><div className="text-sm text-muted mb-2">Live preview</div>
        <div style={style} className="rounded-lg border border-line overflow-hidden" data-theme={mode === 'tokens_dark' ? 'dark' : 'light'}>
          <div className="bg-bg text-ink p-6 space-y-4">
            <div className="flex items-center justify-between"><span className="font-display font-extrabold text-xl">Kuyoto</span><span className="btn btn-primary btn-sm">Join as creator</span></div>
            <h3 className="font-display text-4xl font-extrabold leading-none">Find. Book. Go viral.</h3><p className="text-muted">Local creators for local brands.</p>
            <div className="grid grid-cols-2 gap-3"><div className="card p-4"><div className="text-sm text-muted">Earnings</div><div className="font-display text-2xl font-bold">₹24,500</div><span className="badge badge-brand mt-2">+18%</span></div>
              <div className="card p-4 space-y-2"><span className="badge badge-accent">Featured</span> <span className="badge badge-pop">New</span><div className="input h-9 flex items-center text-sm text-muted">Search…</div></div></div>
            <div className="flex gap-2"><span className="btn btn-primary btn-sm">Primary</span><span className="btn btn-outline btn-sm">Outline</span><span className="sticker bg-accent text-black text-xs">₹500 se shuru</span></div>
          </div></div></div>
    </div>
  </>;
}
