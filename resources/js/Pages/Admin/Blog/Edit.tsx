import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { LocaleTabs } from '@/Components/admin/Fields';
import { ImageField, MediaPicker } from '@/Components/admin/MediaPicker';
import RichEditor from '@/Components/RichEditor';
import { TagInput } from '@/Components/forms';
import { Alert, Button, Card, Field, I, Input, Modal, PageHeader, Progress, Select, Textarea, Title, Toggle } from '@/Components/ui';
import { api } from '@/lib/http';
import { confirm, toast } from '@/lib/swal';
import { r } from '@/lib/route';

export default function BlogEdit({ post, seo, score, authors, categories, allTags, locales, aiEnabled }: any) {
  const [loc, setLoc] = useState('en');
  const [pickImg, setPickImg] = useState<null | ((u: string | null) => void)>(null);
  const [ai, setAi] = useState(false);
  const f = useForm<any>({ ...post, seo });
  const tr = (k: string) => f.data[k]?.[loc] ?? '';
  const setTr = (k: string, v: string) => f.setData(k, { ...(f.data[k] || {}), [loc]: v });
  const s = f.data.seo[loc] || {};
  const setSeo = (k: string, v: any) => f.setData('seo', { ...f.data.seo, [loc]: { ...s, [k]: v } });
  const submit = () => post.id ? f.put(r('admin.blog.update', { post: post.id }), { preserveScroll: true }) : f.post(r('admin.blog.store'));
  return <>
    <Title>{post.id ? tr('title') || 'Edit post' : 'New post'}</Title>
    <PageHeader back={r('admin.blog')} title={post.id ? 'Edit post' : 'New post'} actions={<>{aiEnabled && <Button variant="ghost" icon="wand-magic-sparkles" onClick={() => setAi(true)}>AI draft</Button>}{post.url && <Button variant="ghost" href={post.url} external icon="eye">View</Button>}
      {post.id && <Button variant="ghost" icon="trash" onClick={async () => (await confirm('Delete post?', '', { danger: true })) && router.delete(r('admin.blog.destroy', { post: post.id }))}>Delete</Button>}<Button loading={f.processing} onClick={submit} icon="check">Save</Button></>} />
    <div className="grid gap-6 lg:grid-cols-[1fr_340px]">
      <div className="space-y-4 min-w-0">
        <div className="flex justify-end"><LocaleTabs locales={locales} value={loc} onChange={setLoc} /></div>
        <Input value={tr('title')} onChange={(e: any) => setTr('title', e.target.value)} placeholder="Post title" className="h-14 text-2xl font-display font-bold" />
        {f.errors['title.en'] && <p className="field-error">{f.errors['title.en']}</p>}
        <Textarea rows={2} value={tr('excerpt')} onChange={(e: any) => setTr('excerpt', e.target.value)} placeholder="Short summary (shown on cards)" />
        <RichEditor key={loc} value={tr('body')} onChange={(v) => setTr('body', v)} onImage={() => new Promise((res) => setPickImg(() => res))} />
        <Card><h2 className="font-display font-bold mb-4">SEO ({locales[loc]})</h2>
          {score && loc === 'en' && <div className="mb-4"><div className="flex justify-between text-sm mb-1"><span>SEO score</span><b>{score.score}/100</b></div><Progress value={score.score} tone={score.score >= 80 ? 'brand' : 'accent'} />
            <ul className="mt-3 grid sm:grid-cols-2 gap-1 text-xs">{score.checks.filter((c: any) => !c.ok).map((c: any) => <li key={c.key} className="text-muted"><I n="circle-xmark" className="text-danger" /> {c.tip}</li>)}</ul></div>}
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Meta title" help={`${(s.title || '').length}/60`} className="sm:col-span-2"><Input value={s.title ?? ''} onChange={(e: any) => setSeo('title', e.target.value)} /></Field>
            <Field label="Meta description" help={`${(s.description || '').length}/160`} className="sm:col-span-2"><Textarea rows={2} value={s.description ?? ''} onChange={(e: any) => setSeo('description', e.target.value)} /></Field>
            <Field label="Focus keyword"><Input value={s.keyword ?? ''} onChange={(e: any) => setSeo('keyword', e.target.value)} /></Field>
            <Field label="Canonical" optional><Input value={s.canonical ?? ''} onChange={(e: any) => setSeo('canonical', e.target.value)} /></Field>
            <div className="sm:col-span-2"><Toggle checked={!!s.noindex} onChange={(v) => setSeo('noindex', v)} label="noindex" /></div>
          </div></Card>
      </div>
      <aside className="space-y-4">
        <Card className="space-y-4">
          <Field label="Status"><Select value={f.data.status} onChange={(e: any) => f.setData('status', e.target.value)} options={['draft', 'scheduled', 'published', 'archived']} /></Field>
          {['scheduled', 'published'].includes(f.data.status) && <Field label="Publish at" error={f.errors.published_at}><Input type="datetime-local" value={f.data.published_at ?? ''} onChange={(e: any) => f.setData('published_at', e.target.value)} /></Field>}
          <Field label="URL slug" error={f.errors.slug}><Input prefix="/blog/" value={f.data.slug ?? ''} onChange={(e: any) => f.setData('slug', e.target.value.toLowerCase().replace(/[^a-z0-9-]/g, '-'))} className="pl-14" /></Field>
          <Button variant="ghost" size="sm" onClick={() => f.setData('slug', (f.data.title?.en || '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 80))}>Generate from title</Button>
        </Card>
        <Card className="space-y-4">
          <Field label="Cover image"><ImageField value={f.data.cover_path} url={f.data.cover_url} onChange={(p) => f.setData('cover_path', p)} /></Field>
          <Field label="Category"><Select value={f.data.blog_category_id ?? ''} onChange={(e: any) => f.setData('blog_category_id', e.target.value || null)} placeholder="—" options={categories.map((c: any) => ({ value: c.id, label: c.name }))} /></Field>
          <Field label="Author"><Select value={f.data.author_id ?? ''} onChange={(e: any) => f.setData('author_id', e.target.value || null)} placeholder="—" options={authors.map((a: any) => ({ value: a.id, label: a.name }))} /></Field>
          <Field label="Tags"><TagInput value={f.data.tags} onChange={(v) => f.setData('tags', v)} suggestions={allTags} /></Field>
          <Toggle checked={f.data.allow_comments} onChange={(v) => f.setData('allow_comments', v)} label="Allow comments" />
          <Toggle checked={f.data.is_sponsored} onChange={(v) => f.setData('is_sponsored', v)} label="Sponsored post" help="Adds a visible Sponsored label" />
          {f.data.is_sponsored && <Field label="Sponsor name" error={f.errors.sponsor_name}><Input value={f.data.sponsor_name ?? ''} onChange={(e: any) => f.setData('sponsor_name', e.target.value)} /></Field>}
        </Card>
      </aside>
    </div>
    <MediaPicker open={!!pickImg} onClose={() => { pickImg?.(null); setPickImg(null); }} onPick={(m) => { pickImg?.(m.url); setPickImg(null); }} folder="blog" />
    {ai && <AiDraft onClose={() => setAi(false)} onUse={(d: any) => { f.setData((x: any) => ({ ...x, title: { ...x.title, en: d.title }, body: { ...x.body, en: d.html || d.body }, excerpt: { ...x.excerpt, en: d.excerpt ?? '' }, seo: { ...x.seo, en: { ...x.seo.en, title: d.meta_title ?? d.title, description: d.meta_description ?? '' } } })); setAi(false); }} />}
  </>;
}

function AiDraft({ onClose, onUse }: any) {
  const [topic, setTopic] = useState('');
  const [busy, setBusy] = useState(false);
  const go = async () => { setBusy(true); try { onUse(await api(r('admin.blog.ai'), { body: { topic } })); } catch (e: any) { toast(e.message, 'error'); } finally { setBusy(false); } };
  return <Modal open onClose={onClose} title="AI draft" footer={<Button loading={busy} onClick={go} disabled={topic.length < 5}>Draft it</Button>}>
    <Field label="Topic / target keyword"><Input value={topic} onChange={(e: any) => setTopic(e.target.value)} placeholder="How to find food influencers in Lucknow" /></Field>
    <Alert tone="info" className="mt-4">The draft replaces the English title, body and meta. Always edit before publishing.</Alert>
  </Modal>;
}
