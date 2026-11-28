import { Link, router } from '@inertiajs/react';
import { Badge, Button, Empty, I, Input, PageHeader, Pagination, Tabs, Title } from '@/Components/ui';
import { stateTone } from '@/lib/format';
import { r } from '@/lib/route';

export default function BlogIndex({ posts, filters, counts, visibility }: any) {
  const tabs = ['', 'draft', 'scheduled', 'published', 'archived'].map((s) => ({ value: s, label: s || 'All', count: s ? counts[s] : undefined, href: r('admin.blog') + (s ? `?status=${s}` : '') }));
  return <>
    <Title>Blog</Title>
    <PageHeader title="Blog" actions={<><Button variant="ghost" href={r('admin.r.index', { resource: 'blog-category' })} size="sm">Categories</Button><Button variant="ghost" href={r('admin.r.index', { resource: 'author' })} size="sm">Authors</Button><Button variant="ghost" href={r('admin.r.index', { resource: 'comment' })} size="sm">Comments</Button><Button href={r('admin.blog.create')} icon="plus">New post</Button></>} />
    {visibility && <div className="card p-4 mb-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
      <b>Blog visibility</b>
      {[['enabled', 'Blog on'], ['menus', 'In website menus'], ['index', 'Google can index'], ['sitemap', 'In sitemap']].map(([k, l]) => <span key={k} className="inline-flex items-center gap-1.5"><I n={visibility[k] ? 'circle-check' : 'circle-xmark'} className={visibility[k] ? 'text-success' : 'text-muted'} />{l}</span>)}
      <Button size="sm" variant="soft" className="ml-auto" href={r('admin.settings', { group: 'blog' })} icon="sliders">Change</Button>
      <p className="w-full text-xs text-muted">Tip: keep the blog <b>on</b> + <b>indexable</b> but turn off “In website menus” to rank on Google without showing a Blog link to visitors.</p>
    </div>}
    <div className="flex flex-wrap items-end gap-3 mb-4"><Tabs tabs={tabs} value={filters.status ?? ''} className="flex-1" />
      <form onSubmit={(e: any) => { e.preventDefault(); router.get(r('admin.blog'), { ...filters, q: e.target.q.value }); }}><Input name="q" defaultValue={filters.q} placeholder="Search posts" className="h-9 w-56" /></form></div>
    {posts.data.length === 0 ? <Empty icon="newspaper" title="No posts" action={<Button href={r('admin.blog.create')}>Write the first post</Button>} />
      : <div className="card overflow-x-auto" style={{ padding: 0 }}><table className="table-k"><thead><tr><th>Title</th><th>Category</th><th>Author</th><th>Status</th><th>Published</th><th className="text-right">Views</th></tr></thead>
        <tbody>{posts.data.map((p: any) => <tr key={p.id}><td><Link href={r('admin.blog.edit', { post: p.id })} className="font-medium hover:text-brandink">{p.title}</Link>{p.sponsored && <Badge tone="accent" className="ml-2">Sponsored</Badge>}</td>
          <td>{p.category ?? '—'}</td><td>{p.author ?? '—'}</td><td><Badge tone={stateTone(p.status)}>{p.status}</Badge></td><td className="text-muted">{p.published_at ?? '—'}</td><td className="text-right tabular-nums">{p.views}</td></tr>)}</tbody></table></div>}
    <Pagination links={posts.links} />
  </>;
}
