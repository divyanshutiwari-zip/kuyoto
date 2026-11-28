import { router } from '@inertiajs/react';
import { Badge, Button, Empty, I, PageHeader, Pagination, Tabs, Title } from '@/Components/ui';
import { BrandMark } from '@/Components/showcase';
import { confirm } from '@/lib/swal';
import { cx } from '@/lib/format';
import { r } from '@/lib/route';

const ICON: Record<string, string> = { reel: 'circle-play', review: 'quote-left', case_study: 'arrow-trend-up', brand: 'certificate', photo: 'image' };

/** Superadmin → Our work: everything that proves Kuyoto works — managed in one place, shown everywhere. */
export default function ShowcaseIndex({ items, type, types, counts }: any) {
  const quick = (id: string, data: any) => router.post(r('admin.showcase.quick', { item: id }), data, { preserveScroll: true });
  const tabs = [{ value: '', label: 'All', count: (Object.values(counts) as any[]).reduce((a: number, b: any) => a + Number(b), 0), href: r('admin.showcase') },
    ...Object.entries(types).map(([k, l]: any) => ({ value: k, label: l.split(' (')[0], count: Number(counts[k] ?? 0), href: r('admin.showcase') + '?type=' + k }))];
  return <>
    <Title>Our work</Title>
    <PageHeader title="Our work" sub="Your own proof: reel reviews, client reviews, case studies, client brands and shoot photos. Add once — it appears on the homepage, /work, login and landing pages (you choose where)."
      actions={<><Button variant="ghost" href="/work" external icon="arrow-up-right-from-square">View /work</Button><Button href={r('admin.showcase.create') + (type ? `?type=${type}` : '')} icon="plus">Add</Button></>} />
    <Tabs tabs={tabs} value={type ?? ''} className="mb-5" />
    {items.data.length === 0 ? <Empty icon="clapperboard" title="Nothing here yet" text="Start with 4–6 client brand logos and 3 reel reviews — that alone makes the homepage feel trusted." action={<Button href={r('admin.showcase.create') + '?type=brand'} icon="plus">Add a client brand</Button>} />
      : <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">{items.data.map((w: any) => <div key={w.id} className={cx('card p-0 overflow-hidden flex', w.status === 'draft' && 'opacity-60')} style={{ padding: 0 }}>
        <div className={cx("w-24 shrink-0 relative grid place-items-center", w.type === "brand" ? "bg-white" : "bg-surface2")}>
          {w.cover || w.person_photo || w.creator_photo ? <img src={w.cover || w.person_photo || w.creator_photo} alt="" className="absolute inset-0 size-full object-cover" /> : w.type === 'brand' ? <BrandMark w={w} className="h-8 max-w-[80px] text-xs !text-[#0e1510]" /> : <I n={ICON[w.type]} className="text-2xl text-muted" />}
        </div>
        <div className="p-3.5 min-w-0 flex-1">
          <div className="flex items-center gap-1.5 flex-wrap"><Badge tone="muted" icon={ICON[w.type]}>{types[w.type].split(' (')[0]}</Badge>{w.featured && <Badge tone="accent" icon="star">Featured</Badge>}{w.status === 'draft' && <Badge tone="warning">Draft</Badge>}</div>
          <div className="font-semibold mt-1.5 truncate">{w.title || w.brand || w.person || '—'}</div>
          <div className="text-xs text-muted truncate">{w.type === 'review' ? `“${w.quote}”` : [w.brand, w.creator, w.city].filter(Boolean).join(' · ')}</div>
          <div className="text-[11px] text-muted mt-1">Shows on: {w.places?.length ? w.places.join(', ').replace(/_/g, ' ') : 'nowhere'}</div>
          <div className="mt-2.5 flex items-center gap-1">
            <Button size="sm" variant="soft" href={r('admin.showcase.edit', { item: w.id })} icon="pen">Edit</Button>
            <button onClick={() => quick(w.id, { is_featured: !w.featured })} className="btn-icon size-8" title={w.featured ? 'Unfeature' : 'Feature (shows first)'}><I n="star" solid={w.featured} className={w.featured ? 'text-accent' : ''} /></button>
            <button onClick={() => quick(w.id, { status: w.status === 'draft' ? 'published' : 'draft' })} className="btn-icon size-8" title={w.status === 'draft' ? 'Publish' : 'Hide (draft)'}><I n={w.status === 'draft' ? 'eye-slash' : 'eye'} /></button>
            <button onClick={() => quick(w.id, { move: 'up' })} className="btn-icon size-8" title="Move up"><I n="arrow-up" /></button>
            <button onClick={() => quick(w.id, { move: 'down' })} className="btn-icon size-8" title="Move down"><I n="arrow-down" /></button>
            <button onClick={async () => (await confirm('Remove this item?', '', { danger: true })) && router.delete(r('admin.showcase.destroy', { item: w.id }), { preserveScroll: true })} className="btn-icon size-8 ml-auto text-danger" title="Delete"><I n="trash" /></button>
          </div>
        </div>
      </div>)}</div>}
    <Pagination links={items.links} />
  </>;
}
