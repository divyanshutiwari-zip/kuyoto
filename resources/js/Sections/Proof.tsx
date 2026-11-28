import { useState } from 'react';
import { CmsButton, Heading, S, Shell } from './shared';
import { BrandWall, CaseCard, ReelCard, ReelPlayer, ReviewCard, Work } from '@/Components/showcase';

/** v1.9 sections fed by Superadmin → Our work. They hide themselves when there is nothing to show. */
export function ShowcaseReels({ s }: { s: S }) {
  const d = s.data; const items: Work[] = d.items || [];
  const [play, setPlay] = useState<Work | null>(null);
  if (!items.length) return null;
  return <Shell s={s}>
    <Heading d={d} s={s} />
    <div className="rail-x pb-2 lg:grid lg:grid-cols-5 lg:gap-4 lg:overflow-visible">{items.map((w) => <div key={w.id} className="w-[62%] min-[420px]:w-[44%] sm:w-[30%] lg:w-auto"><ReelCard w={w} onPlay={setPlay} /></div>)}</div>
    {d.button?.label && <div className="mt-6 sm:mt-8 sm:text-center"><CmsButton b={{ style: 'outline', ...d.button }} /></div>}
    <ReelPlayer w={play} onClose={() => setPlay(null)} />
  </Shell>;
}

export function ShowcaseCases({ s }: { s: S }) {
  const d = s.data; const items: Work[] = d.items || [];
  if (!items.length) return null;
  return <Shell s={s}>
    <Heading d={d} s={s} />
    <div className="rail-x pb-2 md:grid md:grid-cols-2 lg:grid-cols-3 md:gap-5 md:overflow-visible">{items.map((w) => <div key={w.id} className="w-[86%] min-[480px]:w-[60%] md:w-auto"><CaseCard w={w} /></div>)}</div>
    {d.button?.label && <div className="mt-6 sm:mt-8 sm:text-center"><CmsButton b={{ style: 'outline', ...d.button }} /></div>}
  </Shell>;
}

export function ShowcaseReviews({ s }: { s: S }) {
  const d = s.data; const items: Work[] = d.items || [];
  if (!items.length) return null;
  return <Shell s={s}>
    <Heading d={d} s={s} />
    <div className="rail-x pb-2 md:block md:columns-2 lg:columns-3 md:gap-4 md:space-y-4 md:overflow-visible">{items.map((w) => <div key={w.id} className="w-[86%] min-[480px]:w-[60%] md:w-auto md:mb-4"><ReviewCard w={w} className="h-full" /></div>)}</div>
  </Shell>;
}

export function ShowcaseBrands({ s }: { s: S }) {
  const d = s.data; const items: Work[] = d.items || [];
  if (!items.length) return null;
  return <Shell s={s}><BrandWall items={items} motion={d.motion !== false} title={d.title} /></Shell>;
}
