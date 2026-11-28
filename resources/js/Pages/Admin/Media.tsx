import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Button, Copy, Field, I, Input, Modal, PageHeader, Pagination, Select, Title } from '@/Components/ui';
import { confirm } from '@/lib/swal';
import { r } from '@/lib/route';

export default function Media({ items, folders, filters }: any) {
  const [sel, setSel] = useState<any>(null);
  const [alt, setAlt] = useState<any>({});
  const upload = (files: FileList | null) => { if (!files?.length) return; router.post(r('admin.media.upload'), { files: Array.from(files), folder: filters.folder || 'cms' }, { forceFormData: true, preserveScroll: true }); };
  return <>
    <Title>Media library</Title>
    <PageHeader title="Media library" sub="Images are resized and converted to WebP automatically." actions={<label className="btn btn-primary cursor-pointer"><I n="upload" />Upload<input type="file" multiple accept="image/*" className="sr-only" onChange={(e) => upload(e.target.files)} /></label>} />
    <div className="flex gap-2 mb-4"><form onSubmit={(e: any) => { e.preventDefault(); router.get(r('admin.media'), { ...filters, q: e.target.q.value }); }} className="flex-1 max-w-sm"><Input name="q" defaultValue={filters.q} placeholder="Search" className="h-9" /></form>
      <Select value={filters.folder ?? ''} onChange={(e: any) => router.get(r('admin.media'), { ...filters, folder: e.target.value })} placeholder="All folders" options={folders} className="h-9 w-auto" /></div>
    <div className="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-8 gap-2">{items.data.map((m: any) => <button key={m.id} onClick={() => { setSel(m); setAlt(m.alt || {}); }} className="aspect-square overflow-hidden rounded-sm border border-line hover:border-brand bg-surface2"><img src={m.url} alt="" loading="lazy" className="size-full object-cover" /></button>)}</div>
    <Pagination links={items.links} />
    {sel && <Modal open onClose={() => setSel(null)} title={sel.name} size="lg" footer={<><Button variant="ghost" className="mr-auto text-danger" onClick={async () => (await confirm('Delete image?', 'If it is used somewhere it will be blocked.', { danger: true })) && router.delete(r('admin.media.destroy', { media: sel.id }), { preserveScroll: true, onSuccess: () => setSel(null) })}>Delete</Button>
      <Button onClick={() => router.put(r('admin.media.update', { media: sel.id }), { alt }, { preserveScroll: true, onSuccess: () => setSel(null) })}>Save</Button></>}>
      <img src={sel.url} alt="" className="w-full max-h-80 object-contain rounded-md bg-surface2" />
      <div className="text-xs text-muted mt-2">{sel.w}×{sel.h} · {Math.round(sel.size / 1024)} KB · {sel.at}</div>
      <div className="flex gap-2 mt-3"><Input value={sel.url} readOnly className="font-mono text-xs" /><Copy text={sel.url} /></div>
      <div className="grid sm:grid-cols-2 gap-3 mt-4"><Field label="Alt text (English)"><Input value={alt.en ?? ''} onChange={(e: any) => setAlt({ ...alt, en: e.target.value })} /></Field><Field label="Alt text (हिन्दी)"><Input value={alt.hi ?? ''} onChange={(e: any) => setAlt({ ...alt, hi: e.target.value })} /></Field></div>
    </Modal>}
  </>;
}
