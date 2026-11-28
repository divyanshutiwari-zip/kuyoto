import { Link } from '@inertiajs/react';
import { Title } from '@/Components/ui';
import { useT } from '@/lib/i18n';

export default function HelpShow({ article: a, related }: any) {
  const t = useT();
  return <div className="container-k py-10 grid gap-10 lg:grid-cols-[1fr_280px]">
    <Title />
    <article className="min-w-0">
      <Link href="/help" className="text-sm text-muted hover:text-ink">← {t('help.title', 'Help centre')}</Link>
      <h1 className="font-display text-[clamp(1.9rem,4vw,2.75rem)] font-extrabold mt-4 leading-tight" style={{ letterSpacing: '-.03em' }}>{a.title}</h1>
      <p className="text-sm text-muted mt-2">{t('help.updated', 'Updated :d', { d: a.updated })}</p>
      <div className="prose-k mt-8" dangerouslySetInnerHTML={{ __html: a.body || '' }} />
    </article>
    {related.length > 0 && <aside><div className="sticky top-24 card"><div className="font-semibold mb-3">{t('help.related', 'Related')}</div><ul className="space-y-2 text-sm">{related.map((x: any) => <li key={x.slug}><Link href={`/help/${x.slug}`} className="text-muted hover:text-ink">{x.title}</Link></li>)}</ul></div></aside>}
  </div>;
}
