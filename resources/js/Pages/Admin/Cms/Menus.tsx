import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { LocaleTabs } from '@/Components/admin/Fields';
import { Button, Card, Check, I, Input, PageHeader, Tabs, Title } from '@/Components/ui';
import { r } from '@/lib/route';

export default function Menus({ menus }: any) {
  const [loc, setLoc] = useState(menus[0]?.location);
  const m = menus.find((x: any) => x.location === loc);
  return <>
    <Title>Menus</Title>
    <PageHeader title="Menus" sub="Header, footer columns, mobile tabs — drag order with the arrows, nest items under a parent." />
    <Tabs value={loc} onChange={setLoc} tabs={menus.map((x: any) => ({ value: x.location, label: x.label, count: x.items.length }))} className="mb-5" />
    {m && (m.id ? <MenuEditor key={m.id} menu={m} /> : <Card><p className="text-muted">This menu doesn’t exist yet — the site shows defaults.</p><Button className="mt-3" onClick={() => router.post(r('admin.menus.store'), { location: m.location }, { preserveScroll: true })}>Create “{m.label}”</Button></Card>)}
  </>;
}

function MenuEditor({ menu }: any) {
  const [lang, setLang] = useState('en');
  const idx = (id: any) => menu.items.findIndex((x: any) => x.id === id);
  const f = useForm<any>({ title: menu.title ?? { en: '' }, items: menu.items.map((i: any) => ({ ...i, label: i.label ?? { en: '' }, parent_index: i.parent_id ? idx(i.parent_id) : null })) });
  const items = f.data.items;
  const set = (i: number, k: string, v: any) => f.setData('items', items.map((x: any, j: number) => j === i ? { ...x, [k]: v } : x));
  const move = (i: number, d: number) => { const j = i + d; if (j < 0 || j >= items.length) return; const n = [...items]; [n[i], n[j]] = [n[j], n[i]];
    f.setData('items', n.map((x: any) => ({ ...x, parent_index: x.parent_index === i ? j : x.parent_index === j ? i : x.parent_index }))); };
  return <Card>
    <div className="flex items-center justify-between mb-4"><Input value={f.data.title[lang] ?? ''} onChange={(e: any) => f.setData('title', { ...f.data.title, [lang]: e.target.value })} placeholder="Column heading (footer)" className="max-w-sm" /><LocaleTabs locales={{ en: 'English', hi: 'हिन्दी' }} value={lang} onChange={setLang} /></div>
    <ul className="space-y-2">{items.map((it: any, i: number) => <li key={i} className={`grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-[1fr_1fr_110px_auto] gap-2 items-center rounded-sm border border-line p-2 ${it.parent_index !== null && it.parent_index !== undefined ? 'ml-8' : ''}`}>
      <Input value={it.label[lang] ?? ''} onChange={(e: any) => set(i, 'label', { ...it.label, [lang]: e.target.value })} placeholder={lang === 'en' ? 'Label' : it.label.en} />
      <Input value={it.url} onChange={(e: any) => set(i, 'url', e.target.value)} placeholder="/page or https://" />
      <Input value={it.icon ?? ''} onChange={(e: any) => set(i, 'icon', e.target.value)} placeholder="icon" />
      <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
        <select value={it.parent_index ?? ''} onChange={(e) => set(i, 'parent_index', e.target.value === '' ? null : Number(e.target.value))} className="input h-9 w-28 text-xs" title="Parent"><option value="">Top level</option>{items.map((p: any, j: number) => j !== i && (p.parent_index === null || p.parent_index === undefined) ? <option key={j} value={j}>— {p.label.en || 'Item ' + (j + 1)}</option> : null)}</select>
        <Check checked={it.new_tab} onChange={(v: boolean) => set(i, 'new_tab', v)} label="New tab" className="text-xs" />
        <Check checked={it.is_visible} onChange={(v: boolean) => set(i, 'is_visible', v)} label="On" className="text-xs" />
        <button type="button" className="btn-icon size-8" onClick={() => move(i, -1)} aria-label="Up"><I n="arrow-up" /></button><button type="button" className="btn-icon size-8" onClick={() => move(i, 1)} aria-label="Down"><I n="arrow-down" /></button>
        <button type="button" className="btn-icon size-8 text-danger" onClick={() => f.setData('items', items.filter((_: any, j: number) => j !== i).map((x: any) => ({ ...x, parent_index: x.parent_index === i ? null : x.parent_index > i ? x.parent_index - 1 : x.parent_index })))} aria-label="Remove"><I n="trash" /></button>
      </div></li>)}</ul>
    <div className="flex justify-between mt-4"><Button variant="soft" size="sm" icon="plus" onClick={() => f.setData('items', [...items, { label: { en: '' }, url: '/', icon: '', badge: '', new_tab: false, is_visible: true, parent_index: null }])}>Add item</Button>
      <Button loading={f.processing} onClick={() => f.put(r('admin.menus.update', { menu: menu.id }), { preserveScroll: true })}>Save menu</Button></div>
  </Card>;
}
