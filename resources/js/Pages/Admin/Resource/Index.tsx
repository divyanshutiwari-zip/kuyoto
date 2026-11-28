import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Button, Check, Empty, I, Input, PageHeader, Select, Title, Stars } from '@/Components/ui';
import { confirm } from '@/lib/swal';
import { cx, stateTone } from '@/lib/format';
import { r } from '@/lib/route';

export function Cell({ c, v }: { c: any; v: any }) {
  switch (c.type) {
    case 'bool': return v ? <I n="circle-check" className="text-success" /> : <I n="circle" solid={false} className="text-muted/50" />;
    case 'badge': return v ? <Badge tone={stateTone(String(v))}>{String(v).replace(/_/g, ' ')}</Badge> : <span className="text-muted">—</span>;
    case 'image': return v ? <img src={v} alt="" className="size-9 rounded-xs object-cover" /> : <span className="size-9 inline-block rounded-xs bg-surface2" />;
    case 'code': return <code className="text-xs bg-surface2 rounded px-1.5 py-0.5">{v}</code>;
    case 'excerpt': return <span className="line-clamp-2 max-w-md">{v}</span>;
    case 'rating': return <Stars value={Number(v) || 0} size="text-xs" />;
    case 'number': return <span className="tabular-nums">{Number(v ?? 0).toLocaleString('en-IN')}</span>;
    case 'money': return <span className="tabular-nums">{v ?? '—'}</span>;
    default: return <span>{v ?? <span className="text-muted">—</span>}</span>;
  }
}

export default function ResourceIndex({ meta, rows, pagination: p, query, canEdit }: any) {
  const [q, setQ] = useState(query.q ?? '');
  const [sel, setSel] = useState<number[]>([]);
  const base = r('admin.r.index', { resource: meta.slug });
  const go = (patch: any) => router.get(base, { ...query, ...patch }, { preserveState: true, replace: true });
  const sort = (n: string) => go({ sort: n, dir: query.sort === n && query.dir !== 'asc' ? 'asc' : 'desc' });
  const bulk = async (a: any) => { if (a.confirm && !(await confirm(a.confirm, '', { danger: a.tone === 'danger' }))) return; router.post(r('admin.r.bulk', { resource: meta.slug }), { ids: sel, action: a.key }, { preserveScroll: true, onSuccess: () => setSel([]) }); };
  const act = async (row: any, a: any) => { if (a.confirm && !(await confirm(a.confirm, '', { danger: a.tone === 'danger' }))) return; router.post(r('admin.r.action', { resource: meta.slug, id: row._id, action: a.key }), {}, { preserveScroll: true }); };
  const exportUrl = r('admin.r.export', { resource: meta.slug }) + '?' + new URLSearchParams(query).toString();
  return <>
    <Title>{meta.label}</Title>
    <PageHeader title={<span className="flex items-center gap-3"><I n={meta.icon} className="text-muted text-xl" />{meta.label}</span>} sub={`${p.total.toLocaleString('en-IN')} total`}
      actions={<><Button href={exportUrl} external variant="ghost" icon="download" size="sm">CSV</Button>{canEdit && meta.canCreate && <Button href={r('admin.r.create', { resource: meta.slug })} icon="plus" size="sm">New {meta.singular.toLowerCase()}</Button>}</>} />
    <div className="flex flex-wrap gap-2 mb-4">
      {meta.searchable && <form onSubmit={(e) => { e.preventDefault(); go({ q, page: 1 }); }} className="relative flex-1 min-w-[220px] max-w-md"><I n="magnifying-glass" className="absolute left-3 top-1/2 -translate-y-1/2 text-muted text-xs" /><Input value={q} onChange={(e: any) => setQ(e.target.value)} placeholder="Search…" className="pl-8 h-9" /></form>}
      {meta.filters.map((f: any) => <Select key={f.name} value={query['f_' + f.name] ?? ''} onChange={(e: any) => go({ ['f_' + f.name]: e.target.value, page: 1 })} placeholder={f.label + ': all'} options={f.options} className="h-9 w-auto" />)}
      {sel.length > 0 && canEdit && <div className="flex items-center gap-2 ml-auto"><span className="text-sm text-muted">{sel.length} selected</span>{meta.bulk.map((a: any) => <Button key={a.key} size="sm" variant={a.tone === 'danger' ? 'danger' : 'soft'} onClick={() => bulk(a)}>{a.label}</Button>)}</div>}
    </div>
    {rows.length === 0 ? <Empty icon={meta.icon} title={`No ${meta.label.toLowerCase()} found`} action={canEdit && meta.canCreate && <Button href={r('admin.r.create', { resource: meta.slug })}>Create one</Button>} />
      : <div className="card overflow-x-auto" style={{ padding: 0 }}><table className="table-k">
        <thead><tr>{canEdit && meta.bulk.length > 0 && <th className="w-10"><Check checked={sel.length === rows.length} onChange={(v: boolean) => setSel(v ? rows.map((x: any) => x._id) : [])} /></th>}
          {meta.columns.map((c: any) => <th key={c.name}><button onClick={() => sort(c.name)} className="inline-flex items-center gap-1 hover:text-ink">{c.label}{query.sort === c.name && <I n={query.dir === 'asc' ? 'arrow-up' : 'arrow-down'} className="text-[10px]" />}</button></th>)}<th /></tr></thead>
        <tbody>{rows.map((row: any) => <tr key={row._id}>
          {canEdit && meta.bulk.length > 0 && <td><Check checked={sel.includes(row._id)} onChange={(v: boolean) => setSel(v ? [...sel, row._id] : sel.filter((x) => x !== row._id))} /></td>}
          {meta.columns.map((c: any, i: number) => <td key={c.name}>{i === 0 || (i === 1 && meta.columns[0].type === 'image') ? <Link href={r('admin.r.edit', { resource: meta.slug, id: row._id })} className="font-medium hover:text-brandink"><Cell c={c} v={row[c.name]} /></Link> : <Cell c={c} v={row[c.name]} />}</td>)}
          <td className="text-right whitespace-nowrap">{canEdit && row._actions.map((a: any) => <button key={a.key} onClick={() => act(row, a)} title={a.label} className={cx('btn-icon size-8 text-xs', a.tone === 'danger' ? 'text-danger' : a.tone === 'success' ? 'text-success' : '')}><I n={a.icon || 'bolt'} /></button>)}
            <Link href={r('admin.r.edit', { resource: meta.slug, id: row._id })} className="btn-icon size-8 text-xs" title={canEdit && !meta.readOnly ? 'Edit' : 'View'}><I n={canEdit && !meta.readOnly ? 'pen' : 'eye'} /></Link></td>
        </tr>)}</tbody></table></div>}
    {p.last > 1 && <div className="flex items-center justify-between mt-4 text-sm text-muted"><span>{p.from}–{p.to} of {p.total}</span><div className="flex gap-1">
      <Button size="sm" variant="soft" disabled={p.current <= 1} onClick={() => go({ page: p.current - 1 })} icon="chevron-left">Prev</Button>
      <Button size="sm" variant="soft" disabled={p.current >= p.last} onClick={() => go({ page: p.current + 1 })} iconRight="chevron-right">Next</Button></div></div>}
  </>;
}
