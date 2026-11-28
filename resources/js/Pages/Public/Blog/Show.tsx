import { Link, useForm } from '@inertiajs/react';
import { Avatar, Button, Field, I, Input, Textarea, Title } from '@/Components/ui';
import { PostCard } from '@/Sections/Convert';
import { useT } from '@/lib/i18n';

export default function BlogShow({ post: p, comments, related, ad }: any) {
  const t = useT();
  const f = useForm({ name: '', email: '', body: '', website: '' });
  const share = (net: string) => {
    const u = encodeURIComponent(p.url), tx = encodeURIComponent(p.title);
    window.open({ wa: `https://wa.me/?text=${tx}%20${u}`, x: `https://x.com/intent/tweet?text=${tx}&url=${u}`, li: `https://www.linkedin.com/sharing/share-offsite/?url=${u}` }[net], '_blank', 'noopener');
  };
  return <article className="pb-16">
    <Title />
    <header className="container-k max-w-4xl pt-10 sm:pt-16 pb-8">
      <div className="flex flex-wrap items-center gap-2 text-sm text-muted mb-4"><Link href="/blog" className="hover:text-ink">{t('nav.blog', 'Blog')}</Link>{p.category && <><span>/</span><span className="text-brandink">{p.category}</span></>}</div>
      <h1 className="font-display text-[clamp(2.2rem,5.5vw,4rem)] font-extrabold leading-[1.02] text-balance" style={{ letterSpacing: '-.04em' }}>{p.title}</h1>
      {p.excerpt && <p className="lede mt-5">{p.excerpt}</p>}
      <div className="mt-6 flex flex-wrap items-center gap-4 text-sm text-muted">
        {p.author && <Link href={`/blog/author/${p.author.slug}`} className="flex items-center gap-2 text-ink"><Avatar src={p.author.avatar} name={p.author.name} size={32} />{p.author.name}</Link>}
        <span>{p.date}</span><span>{p.minutes} min read</span>{p.sponsored && <span className="badge badge-accent">Sponsored{p.sponsor && ` by ${p.sponsor}`}</span>}
      </div>
    </header>
    {p.cover && <div className="container-k max-w-5xl"><img src={p.cover} alt="" className="w-full rounded-xl border border-line aspect-[16/8] object-cover" /></div>}
    <div className="container-k max-w-5xl mt-10 grid gap-10 lg:grid-cols-[1fr_220px]">
      <div className="min-w-0">
        <div className="prose-k" dangerouslySetInnerHTML={{ __html: p.body }} />
        {p.tags.length > 0 && <div className="mt-10 flex flex-wrap gap-2">{p.tags.map((x: any) => <Link key={x.slug} href={`/blog/tag/${x.slug}`} className="chip">#{x.name}</Link>)}</div>}
        {ad && <a href={ad.url} target="_blank" rel="sponsored noopener" className="mt-10 block relative overflow-hidden rounded-lg border border-line"><img src={ad.image} alt={ad.title} className="w-full" /><span className="absolute left-3 top-3 badge bg-black/60 text-white">Sponsored</span></a>}
        {p.author?.bio && <div className="mt-12 card p-6 flex gap-4"><Avatar src={p.author.avatar} name={p.author.name} size={56} /><div><div className="font-display font-bold">{p.author.name}</div><p className="text-muted text-[15px] mt-1">{p.author.bio}</p></div></div>}
        {p.allow_comments && <section className="mt-12">
          <h2 className="font-display text-2xl font-bold mb-5">{t('blog.comments', 'Comments')} <span className="text-muted">{comments.length}</span></h2>
          <div className="space-y-4 mb-8">{comments.map((c: any, i: number) => <div key={i} className="flex gap-3"><Avatar name={c.name} size={36} /><div><div className="text-sm"><b>{c.name}</b> <span className="text-muted">{c.at}</span></div><p className="mt-1">{c.body}</p></div></div>)}</div>
          <form onSubmit={(e) => { e.preventDefault(); f.post(`/blog/${p.slug}/comments`, { preserveScroll: true, onSuccess: () => f.reset() }); }} className="card p-5 grid gap-4 sm:grid-cols-2">
            <Field label={t('form.name', 'Name')} error={f.errors.name}><Input value={f.data.name} onChange={(e: any) => f.setData('name', e.target.value)} required /></Field>
            <Field label={t('form.email', 'Email')} error={f.errors.email} help={t('blog.email_private', 'Never shown publicly')}><Input type="email" value={f.data.email} onChange={(e: any) => f.setData('email', e.target.value)} required /></Field>
            <Field label={t('blog.comment', 'Comment')} error={f.errors.body} className="sm:col-span-2"><Textarea value={f.data.body} onChange={(e: any) => f.setData('body', e.target.value)} required /></Field>
            <input value={f.data.website} onChange={(e) => f.setData('website', e.target.value)} className="hidden" tabIndex={-1} />
            <div><Button type="submit" loading={f.processing}>{t('blog.post_comment', 'Post comment')}</Button></div>
          </form>
        </section>}
      </div>
      <aside className="hidden lg:block"><div className="sticky top-24 space-y-8">
        {p.toc.length > 2 && <nav><div className="text-sm font-semibold mb-3">{t('blog.toc', 'In this article')}</div><ul className="space-y-2 text-sm border-l border-line">{p.toc.map((x: any) => <li key={x.id} className={x.level === 3 ? 'pl-6' : 'pl-3'}><a href={`#${x.id}`} className="text-muted hover:text-ink">{x.text}</a></li>)}</ul></nav>}
        <div><div className="text-sm font-semibold mb-3">{t('blog.share', 'Share')}</div><div className="flex gap-2">
          <button onClick={() => share('wa')} className="btn-icon border border-line" aria-label="WhatsApp"><I n="whatsapp" brand /></button>
          <button onClick={() => share('x')} className="btn-icon border border-line" aria-label="X"><I n="x-twitter" brand /></button>
          <button onClick={() => share('li')} className="btn-icon border border-line" aria-label="LinkedIn"><I n="linkedin" brand /></button></div></div>
      </div></aside>
    </div>
    {related.length > 0 && <section className="container-k mt-20"><h2 className="font-display text-2xl font-bold mb-6">{t('blog.related', 'Keep reading')}</h2><div className="grid gap-8 md:grid-cols-3">{related.map((x: any) => <PostCard key={x.slug} p={x} />)}</div></section>}
  </article>;
}
