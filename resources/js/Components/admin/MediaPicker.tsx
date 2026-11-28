import { useEffect, useState } from 'react';
import { Button, I, Input, Modal } from '../ui';
import { api } from '@/lib/http';
import { r } from '@/lib/route';
import { cx } from '@/lib/format';
import { toast } from '@/lib/swal';

/** Pick or upload an image from the media library. Returns {path,url}. */
export function MediaPicker({ open, onClose, onPick, folder = 'cms' }: { open: boolean; onClose: () => void; onPick: (m: { path: string; url: string }) => void; folder?: string }) {
  const [items, setItems] = useState<any[]>([]);
  const [q, setQ] = useState('');
  const [page, setPage] = useState(1);
  const [last, setLast] = useState(1);
  const [busy, setBusy] = useState(false);
  const load = async (p = 1) => { const d = await api(r('admin.media.browse') + `?page=${p}&q=${encodeURIComponent(q)}`); setItems(p === 1 ? d.data : [...items, ...d.data]); setPage(d.current_page); setLast(d.last_page); };
  useEffect(() => { if (open) load(1).catch(() => {}); }, [open, q]);
  const upload = async (files: FileList | null) => {
    if (!files?.length) return; setBusy(true);
    const fd = new FormData(); Array.from(files).forEach((f) => fd.append('files[]', f)); fd.append('folder', folder);
    try { const d = await api(r('admin.media.upload'), { form: fd }); toast('Uploaded'); if (d.items?.length === 1) { onPick(d.items[0]); onClose(); } else load(1); } catch (e: any) { toast(e.message, 'error'); } finally { setBusy(false); }
  };
  return <Modal open={open} onClose={onClose} title="Media library" size="xl">
    <div className="flex gap-2 mb-4"><Input value={q} onChange={(e: any) => setQ(e.target.value)} placeholder="Search files" className="flex-1" />
      <label className="btn btn-primary cursor-pointer">{busy ? <I n="spinner" className="animate-spin" /> : <I n="upload" />}Upload<input type="file" multiple accept="image/*" className="sr-only" onChange={(e) => upload(e.target.files)} /></label></div>
    <div className="grid grid-cols-3 sm:grid-cols-5 gap-2">{items.map((m) => <button key={m.id} type="button" onClick={() => { onPick({ path: m.path, url: m.url }); onClose(); }} className="group relative aspect-square overflow-hidden rounded-sm border border-line hover:border-brand">
      <img src={m.url} alt="" className="size-full object-cover" loading="lazy" /><span className="absolute inset-x-0 bottom-0 bg-black/60 text-white text-[10px] truncate px-1.5 py-0.5 opacity-0 group-hover:opacity-100">{m.name}</span></button>)}</div>
    {items.length === 0 && <p className="text-center text-sm text-muted py-10">No images yet — upload one.</p>}
    {page < last && <div className="text-center mt-4"><Button variant="soft" size="sm" onClick={() => load(page + 1)}>Load more</Button></div>}
  </Modal>;
}

export function ImageField({ value, url, onChange, aspect = 'aspect-video' }: { value: string | null; url?: string | null; onChange: (path: string | null, url?: string) => void; aspect?: string }) {
  const [open, setOpen] = useState(false);
  const [preview, setPreview] = useState<string | null>(url ?? (value && /^(https?:|\/)/.test(value) ? value : value ? '/storage/' + value : null));
  useEffect(() => { if (url !== undefined) setPreview(url); }, [url]);
  return <div>
    <button type="button" onClick={() => setOpen(true)} className={cx('relative w-full max-w-xs overflow-hidden rounded-sm border-2 border-dashed border-linestrong bg-surface2 hover:border-brand', aspect)}>
      {preview ? <img src={preview} alt="" className="absolute inset-0 size-full object-cover" /> : <span className="absolute inset-0 grid place-items-center text-sm text-muted"><span><I n="image" className="block text-xl mb-1" />Choose image</span></span>}
    </button>
    {value && <button type="button" onClick={() => { onChange(null); setPreview(null); }} className="block text-xs text-muted hover:text-danger mt-1"><I n="xmark" /> Remove</button>}
    <MediaPicker open={open} onClose={() => setOpen(false)} onPick={(m) => { onChange(m.path, m.url); setPreview(m.url); }} />
  </div>;
}
