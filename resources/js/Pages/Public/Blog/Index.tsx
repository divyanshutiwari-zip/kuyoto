import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Empty, I, Input, Pagination, Title } from '@/Components/ui';
import { PostCard } from '@/Sections/Convert';
import { cx } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function BlogIndex({ posts, head, categories, featured, q }: any) {
  const t = useT();
  const [s, setS] = useState(q ?? '');
  const [lead, ...rest] = featured ?? [];
  return <div className="container-k py-10 sm:py-14">
    <Title />
    <header className="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-10">
      <div className="flex items-center gap-4">
        {head.avatar && <img src={head.avatar} alt="" className="size-16 rounded-full object-cover" />}
        <div><h1 className="font-display text-[clamp(2.2rem,5vw,3.75rem)] font-extrabold leading-none" style={{ letterSpacing: '-.04em' }}>{head.title}</h1>{head.subtitle && <p className="lede mt-3">{head.subtitle}</p>}</div>
      </div>
      <form onSubmit={(e) => { e.preventDefault(); router.get('/blog', s ? { q: s } : {}); }} className="relative md:w-80"><I n="magnifying-glass" className="absolute left-3.5 top-1/2 -translate-y-1/2 text-muted text-sm" /><Input value={s} onChange={(e: any) => setS(e.target.value)} placeholder={t('blog.search', 'Search articles')} className="pl-9 rounded-full" /></form>
    </header>
    <div className="scroll-x gap-2 mb-10"><Link href="/blog" className={cx('chip shrink-0', !head.kind && 'chip-on')}>{t('blog.all', 'All')}</Link>{categories.map((c: any) => <Link key={c.slug} href={`/blog/category/${c.slug}`} className={cx('chip shrink-0', head.kind === 'category' && head.title === c.name && 'chip-on')}>{c.name}</Link>)}</div>
    {lead && <div className="grid gap-8 lg:grid-cols-[1.5fr_1fr] mb-14 pb-14 border-b border-line"><PostCard p={lead} big /><div className="grid gap-8">{rest.map((p: any) => <PostCard key={p.slug} p={p} />)}</div></div>}
    {posts.data.length === 0 ? <Empty icon="newspaper" title={t('blog.empty', 'No articles here yet')} /> : <div className="grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">{posts.data.map((p: any) => <PostCard key={p.slug} p={p} />)}</div>}
    <Pagination links={posts.links} />
  </div>;
}
