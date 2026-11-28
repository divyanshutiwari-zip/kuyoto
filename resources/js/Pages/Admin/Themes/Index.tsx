import { Link, router } from '@inertiajs/react';
import { Badge, Button, Card, I, PageHeader, Title } from '@/Components/ui';
import { r } from '@/lib/route';

const sw = (t: any, k: string) => t?.[k] ?? '#888';

export default function ThemesIndex({ themes, live }: any) {
  return <>
    <Title>Themes</Title>
    <PageHeader title="Themes" sub="Each theme has a light and a dark palette. Schedule festive themes with dates; they switch on and off by themselves." />
    {['website', 'panel'].map((scope) => <section key={scope} className="mb-10"><h2 className="font-display text-lg font-bold mb-3 capitalize">{scope === 'website' ? 'Website & apps' : 'Control panel'}</h2>
      <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">{themes.filter((t: any) => t.scope === scope).map((t: any) => <Card key={t.id} pad={false} className={live[scope] === t.id ? 'border-brand ring-4 ring-brand/15 overflow-hidden' : 'overflow-hidden'}>
        <div className="grid grid-cols-2 h-24">{(['tokens_dark', 'tokens_light'] as const).map((m) => <div key={m} className="p-3 flex flex-col justify-between" style={{ background: sw(t[m], 'bg') }}>
          <span className="block h-2.5 w-14 rounded-full" style={{ background: sw(t[m], 'text') }} />
          <span className="flex gap-1">{['brand', 'accent', 'pop'].map((k) => <span key={k} className="size-5 rounded-full border border-black/10" style={{ background: sw(t[m], k) }} />)}</span></div>)}</div>
        <div className="p-4"><div className="flex items-center justify-between"><span className="font-semibold">{t.name}</span>{live[scope] === t.id ? <Badge tone="brand" icon="circle">Live</Badge> : t.is_active ? <Badge tone="accent">Active</Badge> : null}</div>
          {(t.starts_at || t.ends_at) && <div className="text-xs text-accent mt-1"><I n="calendar" /> {t.starts_at} → {t.ends_at}</div>}
          <div className="flex gap-2 mt-3"><Button size="sm" variant="soft" href={r('admin.themes.edit', { theme: t.id })}>Customise</Button>{live[scope] !== t.id && <Button size="sm" variant="ghost" onClick={() => router.post(r('admin.themes.activate', { theme: t.id }), {}, { preserveScroll: true })}>Activate</Button>}
            <Button size="sm" variant="ghost" icon="clone" onClick={() => router.post(r('admin.themes.duplicate', { theme: t.id }))} title="Duplicate" /></div></div>
      </Card>)}</div></section>)}
  </>;
}
