import { Head, Link } from '@inertiajs/react';
import { I } from '@/Components/ui';
import Logo from '@/Components/Logo';
import { rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

/** Link-in-bio page: built for the Instagram in-app browser, so it is one narrow column and loads nothing heavy. */
export default function Bio({ creator: c, links, book }: any) {
  const t = useT();
  return <div className="min-h-screen bg-bg relative overflow-hidden">
    <Head title={`${c.name} (@${c.username})`} />
    <div aria-hidden className="absolute -top-32 left-1/2 -translate-x-1/2 size-[520px] rounded-full blur-3xl opacity-25" style={{ background: 'rgb(var(--brand))' }} />
    <main className="relative mx-auto max-w-md px-5 pt-12 pb-16 text-center">
      <img src={c.photo} alt={c.name} className="mx-auto size-28 rounded-[2rem] object-cover border-4 border-elevated shadow-lg" />
      <h1 className="mt-4 font-display text-2xl font-extrabold">{c.name} {c.verified && <I n="circle-check" className="text-brand text-lg" />}</h1>
      <p className="text-muted text-sm">@{c.username}{c.city && ` · ${c.city}`}</p>
      <div className="mt-2 flex flex-wrap justify-center gap-1.5">{c.level && <span className="badge badge-accent"><I n="medal" /> {c.level.name}</span>}{c.categories?.slice(0, 2).map((x: any) => <span key={x.slug} className="chip text-xs">{x.name}</span>)}</div>
      {c.bio && <p className="mt-4 text-[15px] leading-relaxed text-ink/90 whitespace-pre-line">{c.bio}</p>}
      <Link href={book} className="btn btn-primary w-full mt-6 !h-auto min-h-[52px] py-2.5 px-4 flex-col !gap-0 leading-tight"><span className="font-semibold"><I n="calendar-check" /> {t('bio.book', 'Book me for a collab')}</span>{c.price ? <span className="text-xs opacity-80">{t('book.from_short', 'from')} {rupees(c.price)}</span> : null}</Link>
      <ul className="mt-3 space-y-3">{links.map((l: any) => <li key={l.id}><a href={l.go} rel="noopener nofollow" className="flex items-center gap-3 rounded-full border border-line bg-surface px-5 h-14 font-medium hover:border-brand transition">
        <I n={l.icon || 'link'} brand={['instagram', 'youtube', 'whatsapp'].includes(l.icon)} className="text-lg w-6" /><span className="flex-1 truncate text-left">{l.label}</span><I n="arrow-up-right" className="text-muted text-sm" /></a></li>)}</ul>
      <div className="mt-10 flex flex-col items-center gap-2 text-xs text-muted"><Logo className="h-5 opacity-80" href="/" /><span>{t('bio.made', 'Make your own free page on Kuyoto')}</span></div>
    </main>
  </div>;
}
