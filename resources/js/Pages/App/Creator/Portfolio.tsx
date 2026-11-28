import { router, useForm } from '@inertiajs/react';
import { Badge, Button, Card, Empty, Field, I, Input, PageHeader, Select, Title, Toggle } from '@/Components/ui';
import { ImageInput } from '@/Components/forms';
import { confirm } from '@/lib/swal';
import { useT } from '@/lib/i18n';

export default function Portfolio({ items, limit, video }: any) {
  const t = useT();
  const f = useForm<any>({ url: '', type: 'reel', caption: '', metric: '', brand_name: '', thumbnail: null, video: null });
  const full = limit >= 0 && items.length >= limit;
  const move = (i: number, d: number) => { const ids = items.map((x: any) => x.id); const j = i + d; if (j < 0 || j >= ids.length) return; [ids[i], ids[j]] = [ids[j], ids[i]]; router.post('/creator/portfolio/reorder', { ids }, { preserveScroll: true }); };
  return <>
    <Title>{t('nav.portfolio', 'Portfolio')}</Title>
    <PageHeader title={t('nav.portfolio', 'Portfolio')} sub={t('port.sub', 'Paste links to your best reels, posts and videos. Star up to 3 to feature on the homepage.')} />
    <div className="grid gap-6 lg:grid-cols-[1fr_360px] items-start">
      <div>{items.length === 0 ? <Empty icon="images" title={t('port.empty', 'Add your best work')} text={t('port.empty_text', 'Profiles with 3+ samples get booked far more often.')} />
        : <div className="grid grid-cols-2 sm:grid-cols-3 gap-3">{items.map((p: any, i: number) => <div key={p.id} className="card overflow-hidden" style={{ padding: 0 }}>
          <div className="relative aspect-[4/5] bg-surface2">{p.thumb ? <img src={p.thumb} alt="" className="size-full object-cover" /> : <div className="size-full grid place-items-center text-3xl text-muted"><I n="play" /></div>}
            {p.is_showcased && <span className="absolute left-2 top-2 sticker bg-accent text-black text-xs"><I n="star" /></span>}{p.metric && <span className="absolute right-2 top-2 badge bg-black/60 text-white">{p.metric}</span>}</div>
          <div className="p-3"><div className="text-sm font-medium truncate">{p.brand_name || p.caption || p.platform || p.type}</div>
            <div className="flex items-center justify-between mt-2">
              <div className="flex"><button className="btn-icon size-8" onClick={() => move(i, -1)} aria-label="Move left"><I n="arrow-left" /></button><button className="btn-icon size-8" onClick={() => move(i, 1)} aria-label="Move right"><I n="arrow-right" /></button></div>
              <div className="flex"><button className="btn-icon size-8" title={t('port.feature', 'Feature')} onClick={() => router.put(`/creator/portfolio/${p.id}`, { is_showcased: !p.is_showcased, caption: p.caption, metric: p.metric, brand_name: p.brand_name }, { preserveScroll: true })}><I n="star" solid={p.is_showcased} className={p.is_showcased ? 'text-accent' : ''} /></button>
                <a className="btn-icon size-8" href={p.url} target="_blank" rel="noopener" aria-label="Open"><I n="arrow-up-right-from-square" /></a>
                <button className="btn-icon size-8" onClick={async () => (await confirm(t('port.remove', 'Remove this item?'), '', { danger: true })) && router.delete(`/creator/portfolio/${p.id}`, { preserveScroll: true })} aria-label="Delete"><I n="trash" /></button></div>
            </div>{p.status !== 'visible' && <Badge tone="warning">{p.status}</Badge>}</div>
        </div>)}</div>}</div>
      <Card className="lg:sticky lg:top-24"><h2 className="font-display text-lg font-bold mb-4">{t('port.add', 'Add work')} <span className="text-sm text-muted font-normal">{limit >= 0 && `${items.length}/${limit}`}</span></h2>
        {full ? <p className="text-sm text-muted">{t('port.full', 'You’ve reached your plan limit.')} <a href="/creator/plan" className="text-brandink">{t('plan.upgrade', 'Upgrade')}</a></p>
          : <form onSubmit={(e) => { e.preventDefault(); f.post('/creator/portfolio', { forceFormData: true, preserveScroll: true, onSuccess: () => f.reset() }); }} className="space-y-3">
            <Field label={t('port.link', 'Link to the post')} error={f.errors.url}><Input type="url" value={f.data.url} onChange={(e: any) => f.setData('url', e.target.value)} placeholder="https://instagram.com/reel/…" /></Field>
            <div className="grid grid-cols-2 gap-3"><Field label={t('port.type', 'Type')}><Select value={f.data.type} onChange={(e: any) => f.setData('type', e.target.value)} options={['reel', 'post', 'video', 'short', 'story', 'carousel', 'photo']} /></Field>
              <Field label={t('port.result', 'Result')} optional><Input value={f.data.metric} onChange={(e: any) => f.setData('metric', e.target.value)} placeholder="120K views" /></Field></div>
            <Field label={t('port.brand', 'Brand')} optional error={f.errors.brand_name}><Input value={f.data.brand_name} onChange={(e: any) => f.setData('brand_name', e.target.value)} /></Field>
            <Field label={t('port.caption', 'Caption')} optional error={f.errors.caption}><Input value={f.data.caption} onChange={(e: any) => f.setData('caption', e.target.value)} /></Field>
            <Field label={t('port.thumb', 'Thumbnail')} optional help={t('port.thumb_help', 'We fetch one automatically for YouTube.')}><ImageInput value={f.data.thumbnail} onChange={(v) => f.setData('thumbnail', v)} aspect="aspect-[4/3]" /></Field>
            {video && <Field label={t('port.video', 'Or upload a video (max 50MB)')} optional><input type="file" accept="video/mp4,video/quicktime" onChange={(e) => f.setData('video', e.target.files?.[0] ?? null)} className="text-sm" /></Field>}
            <Button type="submit" className="w-full" loading={f.processing} disabled={!f.data.url && !f.data.video}>{t('port.add_btn', 'Add to portfolio')}</Button>
          </form>}
      </Card>
    </div>
  </>;
}
