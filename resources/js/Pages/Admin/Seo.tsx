import { Link, useForm } from '@inertiajs/react';
import { Button, Card, Field, I, Input, PageHeader, Textarea, Title } from '@/Components/ui';
import { cx } from '@/lib/format';
import { r } from '@/lib/route';
import { useAdmin } from '@/Layouts/AdminShell';

export default function Seo({ pages, posts, files, notFound, redirects, sitemap, robotsUrl, llmsUrl }: any) {
  const { can } = useAdmin();
  const f = useForm({ ...files });
  const sc = (n: number) => cx('badge', n >= 80 ? 'badge-brand' : n >= 50 ? 'badge-accent' : 'badge-danger');
  return <>
    <Title>SEO</Title>
    <PageHeader title="SEO & AEO" sub="Per-page scores, robots.txt, llms.txt for AI search, tracking and redirects." actions={<><a href={sitemap} target="_blank" rel="noopener" className="btn btn-ghost btn-sm">sitemap.xml</a><a href={robotsUrl} target="_blank" rel="noopener" className="btn btn-ghost btn-sm">robots.txt</a><a href={llmsUrl} target="_blank" rel="noopener" className="btn btn-ghost btn-sm">llms.txt</a></>} />
    <div className="grid gap-4 lg:grid-cols-2 mb-4">
      <Card pad={false}><div className="p-5 pb-2 font-display font-bold">Pages (lowest score first)</div><table className="table-k"><thead><tr><th>Page</th><th>EN</th><th>HI</th></tr></thead>
        <tbody>{pages.map((p: any) => <tr key={p.id}><td><Link href={r('admin.cms.builder', { page: p.id })} className="hover:text-brandink">{p.title}</Link>{p.noindex && <span className="badge badge-muted ml-2">noindex</span>}</td><td><span className={sc(p.en)}>{p.en}</span></td><td><span className={sc(p.hi)}>{p.hi}</span></td></tr>)}</tbody></table></Card>
      <div className="space-y-4">
        <Card><div className="flex justify-between mb-2"><h2 className="font-display font-bold">Top 404s</h2><Link href={r('admin.r.index', { resource: 'not-found' })} className="text-sm text-brandink">All</Link></div>
          {notFound.length === 0 ? <p className="text-sm text-muted">No broken links logged.</p> : notFound.map((n: any) => <div key={n.path} className="flex justify-between text-sm py-1"><code className="text-xs">{n.path}</code><span className="tabular-nums">{n.hits}</span></div>)}
          <Link href={r('admin.r.index', { resource: 'redirect' })} className="btn btn-soft btn-sm mt-3">Redirects ({redirects})</Link></Card>
        <Card><h2 className="font-display font-bold mb-2">Blog posts missing meta</h2>{posts.filter((p: any) => !p.has_meta).slice(0, 8).map((p: any) => <Link key={p.id} href={r('admin.blog.edit', { post: p.id })} className="block text-sm py-1 hover:text-brandink"><I n="circle-exclamation" className="text-warning" /> {p.title}</Link>)}
          {posts.every((p: any) => p.has_meta) && <p className="text-sm text-success">All posts have descriptions.</p>}</Card>
      </div>
    </div>
    <Card><form onSubmit={(e) => { e.preventDefault(); f.put(r('admin.seo.files'), { preserveScroll: true }); }} className="grid gap-4 lg:grid-cols-2">
      <Field label="Title template" help="{title} and {site} are replaced" error={f.errors.title_template}><Input value={f.data.title_template} onChange={(e: any) => f.setData('title_template', e.target.value)} /></Field>
      <Field label="Default meta description"><Input value={f.data.default_description} onChange={(e: any) => f.setData('default_description', e.target.value)} /></Field>
      <Field label="Google Analytics 4 ID" error={f.errors.ga4}><Input value={f.data.ga4} onChange={(e: any) => f.setData('ga4', e.target.value.toUpperCase())} placeholder="G-XXXXXXX" /></Field>
      <Field label="Google Search Console verification"><Input value={f.data.gsc} onChange={(e: any) => f.setData('gsc', e.target.value)} /></Field>
      <Field label="robots.txt"><Textarea rows={8} className="font-mono text-xs" value={f.data.robots} onChange={(e: any) => f.setData('robots', e.target.value)} /></Field>
      <Field label="llms.txt (for ChatGPT, Perplexity, Gemini…)" help="Empty = auto-generated summary"><Textarea rows={8} className="font-mono text-xs" value={f.data.llms} onChange={(e: any) => f.setData('llms', e.target.value)} /></Field>
      <Field label="Extra <head> code" help="Pixels, verification tags. Loaded on public pages only."><Textarea rows={4} className="font-mono text-xs" value={f.data.head_scripts} onChange={(e: any) => f.setData('head_scripts', e.target.value)} /></Field>
      <Field label="Extra code before </body>"><Textarea rows={4} className="font-mono text-xs" value={f.data.body_scripts} onChange={(e: any) => f.setData('body_scripts', e.target.value)} /></Field>
      {can('seo.edit') && <div className="lg:col-span-2"><Button type="submit" loading={f.processing}>Save SEO settings</Button></div>}
    </form></Card>
  </>;
}
