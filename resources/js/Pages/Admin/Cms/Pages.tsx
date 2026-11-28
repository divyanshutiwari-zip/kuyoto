import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Button, Field, I, Input, Modal, PageHeader, Select, Title } from '@/Components/ui';
import { cx } from '@/lib/format';
import { r } from '@/lib/route';

export default function Pages({ pages, templates }: any) {
  const [open, setOpen] = useState(false);
  const f = useForm({ title: '', slug: '', template: 'default', from: '' });
  return <>
    <Title>Pages</Title>
    <PageHeader title="Pages & sections" sub="Every page on the website is built from sections you can add, reorder, translate and schedule." actions={<Button icon="plus" onClick={() => setOpen(true)}>New page</Button>} />
    <div className="card overflow-x-auto" style={{ padding: 0 }}><table className="table-k"><thead><tr><th>Page</th><th>URL</th><th>Sections</th><th>SEO</th><th>Status</th><th>Updated</th><th /></tr></thead>
      <tbody>{pages.map((p: any) => <tr key={p.id}><td><Link href={r('admin.cms.builder', { page: p.id })} className="font-medium hover:text-brandink">{p.title}</Link>{p.system && <Badge className="ml-2">system</Badge>}</td>
        <td><a href={p.url} target="_blank" rel="noopener" className="text-muted hover:text-ink font-mono text-xs">/{p.slug === 'home' ? '' : p.slug}</a></td><td className="tabular-nums">{p.sections}</td>
        <td><span className={cx('badge', p.score >= 80 ? 'badge-brand' : p.score >= 50 ? 'badge-accent' : 'badge-danger')}>{p.score}</span></td>
        <td><Badge tone={p.status === 'published' ? 'brand' : 'muted'}>{p.status}</Badge></td><td className="text-muted">{p.updated}</td>
        <td className="text-right"><Button size="sm" variant="soft" icon="pen" href={r('admin.cms.builder', { page: p.id })}>Edit</Button></td></tr>)}</tbody></table></div>
    <Modal open={open} onClose={() => setOpen(false)} title="New page" footer={<Button loading={f.processing} onClick={() => f.post(r('admin.cms.pages.store'))}>Create</Button>}>
      <div className="space-y-4">
        <Field label="Title" error={f.errors.title}><Input value={f.data.title} onChange={(e: any) => { f.setData((d) => ({ ...d, title: e.target.value, slug: d.slug || '' })); }} onBlur={() => !f.data.slug && f.setData('slug', f.data.title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, ''))} /></Field>
        <Field label="URL" error={f.errors.slug}><Input prefix="/" value={f.data.slug} onChange={(e: any) => f.setData('slug', e.target.value.toLowerCase().replace(/[^a-z0-9-]/g, '-'))} /></Field>
        <Field label="Template"><Select value={f.data.template} onChange={(e: any) => f.setData('template', e.target.value)} options={templates} /></Field>
        <Field label="Copy sections from" optional><Select value={f.data.from} onChange={(e: any) => f.setData('from', e.target.value)} placeholder="Start empty" options={pages.map((p: any) => ({ value: p.id, label: p.title }))} /></Field>
      </div>
    </Modal>
  </>;
}
