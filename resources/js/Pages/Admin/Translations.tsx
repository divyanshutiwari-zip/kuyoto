import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Button, Card, Input, PageHeader, Segmented, Select, Title, Toggle } from '@/Components/ui';
import { r } from '@/lib/route';

export default function Translations({ locale, locales, rows, total, page, missing, filters, languages = [] }: any) {
  const [code, setCode] = useState(''); const [name, setName] = useState('');
  const f = useForm<any>({ locale, values: Object.fromEntries(rows.map((x: any) => [x.key, x.value])) });
  const go = (p: any) => router.get(r('admin.translations'), { locale, ...filters, ...p }, { preserveState: false });
  const pages = Math.ceil(total / 100);
  return <>
    <Title>Translations</Title>
    <PageHeader title="Translations" sub={`Every button, label and message. ${missing} keys missing in ${locales[locale]}.`} actions={<Button loading={f.processing} disabled={!f.isDirty} onClick={() => f.put(r('admin.translations.update'), { preserveScroll: true })}>Save</Button>} />
    <Card className="mb-5">
      <h2 className="font-display font-bold">Languages</h2>
      <p className="text-sm text-muted mb-3">Switch a language on to show it in the website menu. A new language shows English until you translate it (here, or Export → translate → Import).</p>
      <div className="divide-y divide-line">{languages.map((l: any) => <div key={l.code} className="flex flex-wrap items-center gap-3 py-2.5">
        <code className="text-xs w-12">{l.code}</code><span className="font-medium flex-1 min-w-[120px]">{l.name} {l.custom && <Badge>added</Badge>}</span>
        <a className="btn btn-ghost btn-sm" href={r('admin.translations.export') + '?locale=' + l.code}><i className="fa-solid fa-download" /> Export</a>
        <label className="btn btn-ghost btn-sm cursor-pointer"><i className="fa-solid fa-upload" /> Import<input type="file" accept="application/json,.json" className="sr-only" onChange={(e) => { const file = e.target.files?.[0]; if (file) router.post(r('admin.translations.import'), { locale: l.code, file }, { forceFormData: true, preserveScroll: true }); }} /></label>
        <Toggle checked={l.enabled} disabled={l.code === 'en'} onChange={(v: boolean) => router.post(r('admin.translations.languages.toggle'), { code: l.code, on: v }, { preserveScroll: true })} label={l.enabled ? 'On website' : 'Hidden'} />
      </div>)}</div>
      <form className="mt-3 flex flex-wrap gap-2" onSubmit={(e) => { e.preventDefault(); router.post(r('admin.translations.languages.add'), { code, name }, { preserveScroll: true, onSuccess: () => { setCode(''); setName(''); } }); }}>
        <Input value={code} onChange={(e: any) => setCode(e.target.value.toLowerCase().replace(/[^a-z]/g, '').slice(0, 4))} placeholder="code (pa)" className="w-28 h-9" />
        <Input value={name} onChange={(e: any) => setName(e.target.value)} placeholder="Name (ਪੰਜਾਬੀ / Punjabi)" className="w-64 h-9" />
        <Button type="submit" size="sm" disabled={code.length < 2 || !name} icon="plus">Add language</Button>
      </form>
    </Card>
    <div className="flex flex-wrap gap-2 mb-4"><Select value={locale} onChange={(e: any) => go({ locale: e.target.value })} options={locales} className="h-9 w-auto" />
      <form onSubmit={(e: any) => { e.preventDefault(); go({ q: e.target.q.value, page: 1 }); }}><Input name="q" defaultValue={filters.q} placeholder="Search key or text" className="h-9 w-64" /></form>
      <Segmented value={filters.only ?? ''} onChange={(v) => go({ only: v, page: 1 })} options={[{ value: '', label: 'All' }, { value: 'missing', label: 'Missing' }]} /></div>
    <div className="card overflow-x-auto" style={{ padding: 0 }}><table className="table-k"><thead><tr><th className="w-1/4">Key</th><th className="w-1/3">English</th><th>{locales[locale]}</th></tr></thead>
      <tbody>{rows.map((x: any) => <tr key={x.key}><td><code className="text-[11px] break-all">{x.key}</code></td><td className="text-sm">{x.en}</td>
        <td><Input value={f.data.values[x.key] ?? ''} placeholder={x.default || '—'} onChange={(e: any) => f.setData('values', { ...f.data.values, [x.key]: e.target.value })} lang={locale} className={x.overridden ? 'border-brand/50' : ''} /></td></tr>)}</tbody></table></div>
    {pages > 1 && <div className="flex justify-center gap-2 mt-4"><Button size="sm" variant="soft" disabled={page <= 1} onClick={() => go({ page: page - 1 })}>Prev</Button><span className="text-sm text-muted self-center">{page}/{pages}</span><Button size="sm" variant="soft" disabled={page >= pages} onClick={() => go({ page: page + 1 })}>Next</Button></div>}
  </>;
}
