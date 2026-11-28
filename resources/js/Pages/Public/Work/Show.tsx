import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { I, Title } from '@/Components/ui';
import { BrandMark, CaseCard, ReelCard, ReelPlayer, ReviewCard, Work } from '@/Components/showcase';
import { useT } from '@/lib/i18n';

/** /work/{slug} — one case study: who, what we did, the numbers, the reel and the client's words. */
export default function WorkShow({ w, more, reels }: any) {
  const t = useT();
  const [play, setPlay] = useState<Work | null>(null);
  return <article className="pb-16">
    <Title />
    <header className="container-k pt-6 sm:pt-10">
      <nav className="text-sm text-muted mb-4 flex items-center gap-2"><Link href="/work" className="hover:text-ink">{t('work.eyebrow', 'Our work')}</Link><I n="chevron-right" className="text-[10px]" /><span className="truncate">{w.brand}</span></nav>
      <div className="grid gap-6 lg:grid-cols-[1.1fr_1fr] lg:items-end">
        <div>
          <BrandMark w={w} className="h-9 max-w-[180px] text-xl" />
          <h1 className="mt-4 font-display text-[clamp(1.9rem,5vw,3.6rem)] font-extrabold leading-[1]" style={{ letterSpacing: '-.04em' }}>{w.title}</h1>
          <p className="mt-3 text-muted">{[w.category, w.city, w.creator && `${t('work.with', 'with')} ${w.creator}`, w.date].filter(Boolean).join(' · ')}</p>
        </div>
        {w.metrics?.length > 0 && <dl className="grid grid-cols-2 sm:grid-cols-3 gap-2">{w.metrics.map((m: any) => <div key={m.label} className="card k-wedge px-4 py-3"><dd className="font-display text-2xl sm:text-3xl font-extrabold text-brandink leading-none">{m.value}</dd><dt className="text-xs text-muted mt-1.5">{m.label}</dt></div>)}</dl>}
      </div>
    </header>
    {w.cover && <div className="container-k mt-6"><img src={w.cover} alt="" className="w-full max-h-[520px] object-cover rounded-xl border border-line" /></div>}
    <div className="container-k mt-8 grid gap-10 lg:grid-cols-[1fr_340px]">
      <div className="min-w-0">
        {w.body ? <div className="prose-k" dangerouslySetInnerHTML={{ __html: w.body }} /> : null}
        {w.gallery?.length > 0 && <div className="mt-8 grid grid-cols-2 gap-3">{w.gallery.map((g: string, i: number) => <img key={i} src={g} alt="" loading="lazy" className="w-full aspect-square object-cover rounded-lg border border-line" />)}</div>}
        {w.quote && <div className="mt-8"><ReviewCard w={w} /></div>}
      </div>
      <aside className="space-y-4">
        <div className="grid grid-cols-2 lg:grid-cols-1 gap-3">{(w.embed || w.reel) && <ReelCard w={w} onPlay={setPlay} />}
        {reels.filter((r: Work) => r.id !== w.id).slice(0, 2).map((r: Work) => <ReelCard key={r.id} w={r} onPlay={setPlay} />)}</div>
        <div className="card p-5"><h2 className="font-display font-bold text-lg">{t('work.want', 'Want results like this?')}</h2><p className="text-sm text-muted mt-1">{t('work.want_t', 'Book a local creator in 2 minutes. You pay only after they accept.')}</p><Link href="/creators" className="btn btn-primary w-full mt-4">{t('work.cta_brand', 'Book a creator')}</Link></div>
      </aside>
    </div>
    {more.length > 0 && <section className="container-k mt-16"><h2 className="font-display text-2xl font-bold mb-5">{t('work.more', 'More case studies')}</h2>
      <div className="rail-x pb-2 md:grid md:grid-cols-3 md:gap-5 md:overflow-visible">{more.map((m: Work) => <div key={m.id} className="w-[86%] min-[480px]:w-[60%] md:w-auto"><CaseCard w={m} /></div>)}</div></section>}
    <ReelPlayer w={play} onClose={() => setPlay(null)} />
  </article>;
}
