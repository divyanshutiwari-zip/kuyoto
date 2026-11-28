import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Button, Card, Empty, I, Input, Title } from '@/Components/ui';
import { useT } from '@/lib/i18n';

export default function HelpIndex({ q, groups, popular, whatsapp }: any) {
  const t = useT();
  const [s, setS] = useState(q ?? '');
  return <div className="container-k py-12">
    <Title />
    <div className="max-w-2xl mx-auto text-center mb-12">
      <h1 className="font-display text-[clamp(2.2rem,5vw,3.5rem)] font-extrabold" style={{ letterSpacing: '-.04em' }}>{t('help.title', 'How can we help?')}</h1>
      <form onSubmit={(e) => { e.preventDefault(); router.get('/help', s ? { q: s } : {}); }} className="relative mt-6"><I n="magnifying-glass" className="absolute left-4 top-1/2 -translate-y-1/2 text-muted" />
        <Input value={s} onChange={(e: any) => setS(e.target.value)} placeholder={t('help.search', 'Search: payout, refund, verification…')} className="h-14 pl-11 rounded-full text-base" /></form>
      {!q && popular.length > 0 && <div className="mt-4 flex flex-wrap justify-center gap-2">{popular.map((a: any) => <Link key={a.slug} href={`/help/${a.slug}`} className="chip">{a.title}</Link>)}</div>}
    </div>
    {groups.length === 0 ? <Empty icon="life-ring" title={t('help.none', 'No articles found')} text={t('help.none_text', 'Try other words or message our team.')} />
      : <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">{groups.map((g: any) => <Card key={g.category}><h2 className="font-display text-lg font-bold mb-3">{g.label}</h2>
        <ul className="space-y-2">{g.items.map((a: any) => <li key={a.slug}><Link href={`/help/${a.slug}`} className="text-muted hover:text-ink">{a.title}</Link></li>)}</ul></Card>)}</div>}
    <div className="mt-14 card p-6 sm:p-8 flex flex-col sm:flex-row items-center justify-between gap-4">
      <div><h2 className="font-display text-xl font-bold">{t('help.still', 'Still stuck?')}</h2><p className="text-muted">{t('help.still_text', 'Our team replies within a few hours on working days.')}</p></div>
      <div className="flex gap-2">{whatsapp && <Button href={`https://wa.me/${String(whatsapp).replace(/\D/g, '')}`} external icon="whatsapp" variant="outline">WhatsApp</Button>}<Button href="/contact">{t('help.contact', 'Contact us')}</Button></div>
    </div>
  </div>;
}
