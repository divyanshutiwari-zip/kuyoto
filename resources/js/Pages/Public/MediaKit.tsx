import { Button, I, Title } from '@/Components/ui';
import { deliverableLabel, rupees } from '@/lib/format';

export default function MediaKit({ kit, creator: c, socials, audience, rates, work, bookUrl }: any) {
  const has = (s: string) => (kit.sections || []).includes(s);
  return <div className="container-k max-w-4xl py-10" style={kit.accent ? { ['--brand' as any]: kit.accent.replace('#', '').match(/../g)!.map((h: string) => parseInt(h, 16)).join(' ') } : undefined}>
    <Title>{`${c.name} — media kit`}</Title>
    <header className="flex flex-col sm:flex-row items-center gap-6 text-center sm:text-left">
      <img src={c.photo} alt={c.name} className="size-36 rounded-xl object-cover border border-line" />
      <div><h1 className="font-display text-4xl font-extrabold" style={{ letterSpacing: '-.04em' }}>{c.name}</h1><p className="text-lg text-muted mt-1">{kit.headline}</p>
        <div className="mt-3 flex flex-wrap justify-center sm:justify-start gap-2">{c.categories.map((x: any) => <span key={x.slug} className="chip h-7 text-xs">{x.name}</span>)}<span className="chip h-7 text-xs"><I n="location-dot" className="text-pop" />{c.city}</span></div></div>
    </header>
    {c.bio && <p className="mt-8 text-lg leading-relaxed">{c.bio}</p>}
    {has('stats') && <div className="mt-10 grid grid-cols-2 sm:grid-cols-4 gap-px overflow-hidden rounded-lg border border-line bg-line">
      {[[c.followers, 'Followers'], [c.engagement ? c.engagement + '%' : '—', 'Engagement'], [c.rating ? c.rating.toFixed(1) + ' / 5' : '—', 'Rating'], [c.reviews, 'Reviews']].map(([v, l]: any) => <div key={l} className="bg-bg p-5 text-center"><div className="font-display text-3xl font-bold">{v}</div><div className="text-sm text-muted">{l}</div></div>)}
    </div>}
    {has('stats') && socials.length > 0 && <div className="mt-4 grid sm:grid-cols-3 gap-3">{socials.map((s: any) => <div key={s.platform} className="card p-4 capitalize"><div className="text-sm text-muted">{s.platform}</div><div className="font-display text-2xl font-bold">{s.followers}</div></div>)}</div>}
    {has('audience') && audience && <section className="mt-10"><h2 className="font-display text-xl font-bold mb-3">Audience</h2><div className="card p-5 grid sm:grid-cols-3 gap-6 text-sm">
      <div>{(audience.cities || []).map((x: any) => <div key={x.city} className="flex justify-between py-0.5"><span>{x.city}</span><b>{x.pct}%</b></div>)}</div>
      <div>{Object.entries(audience.age || {}).map(([k, v]: any) => <div key={k} className="flex justify-between py-0.5"><span>{k}</span><b>{v}%</b></div>)}</div>
      <div>{Object.entries(audience.gender || {}).map(([k, v]: any) => <div key={k} className="flex justify-between py-0.5 capitalize"><span>{k}</span><b>{v}%</b></div>)}</div></div></section>}
    {has('work') && work.length > 0 && <section className="mt-10"><h2 className="font-display text-xl font-bold mb-3">Recent work</h2><div className="grid grid-cols-3 gap-3">{work.map((w: any, i: number) =>
      <a key={i} href={w.url} target="_blank" rel="noopener nofollow" className="relative aspect-[4/5] overflow-hidden rounded-md bg-surface2">{w.thumb && <img src={w.thumb} alt="" className="size-full object-cover" />}{w.metric && <span className="absolute bottom-2 left-2 badge bg-accent text-black">{w.metric}</span>}</a>)}</div></section>}
    {has('rates') && rates.length > 0 && <section className="mt-10"><h2 className="font-display text-xl font-bold mb-3">Packages</h2><div className="card divide-y divide-line">{rates.map((r: any) =>
      <div key={r.deliverable} className="flex justify-between p-4"><span>{r.title || deliverableLabel(r.deliverable)}</span><b className="font-display">{rupees(r.price)}</b></div>)}</div></section>}
    <div className="mt-10 text-center"><Button href={bookUrl} size="lg">Book {c.name.split(' ')[0]} on Kuyoto</Button><p className="text-xs text-muted mt-3">Safe payments · GST invoice · money-back protection</p></div>
  </div>;
}
