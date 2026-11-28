import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Button, Card, Check, Field, I, Input, PageHeader, Select, Textarea, Title, Toggle } from '@/Components/ui';
import { ChoiceTile } from '@/Components/app';
import { ImageField, MediaPicker } from '@/Components/admin/MediaPicker';
import RichEditor from '@/Components/RichEditor';
import { r } from '@/lib/route';

const ICON: Record<string, string> = { reel: 'circle-play', review: 'quote-left', case_study: 'arrow-trend-up', brand: 'certificate', photo: 'image' };
const HELP: Record<string, string> = {
  reel: 'A reel or YouTube video from a collab (or a client’s video review). Paste the link — it plays right on the site.',
  review: 'What a client said about Kuyoto. Add their photo and, if they made one, their reel review link.',
  case_study: 'The full story of one collab: who, what was made, and the result in numbers. Gets its own page at /work/…',
  brand: 'A business you have done a collab for. Shows in the moving logo strip.',
  photo: 'A behind-the-scenes or final photo from a shoot.',
};

/** Add / edit one "Our work" item — the form shows only what that type needs. */
export default function ShowcaseEdit({ item, types, places }: any) {
  const f = useForm<any>({ type: item.type ?? 'reel', status: item.status ?? 'published', is_featured: !!item.is_featured, sort: item.sort ?? 0, title: item.title ?? '', brand_name: item.brand_name ?? '', brand_logo: item.brand_logo ?? null,
    brand_url: item.brand_url ?? '', creator_name: item.creator_name ?? '', creator_username: item.creator_username ?? '', city: item.city ?? '', category: item.category ?? '', cover: item.cover ?? null, gallery: item.gallery ?? [],
    reel_url: item.reel_url ?? '', quote: item.quote ?? '', person_name: item.person_name ?? '', person_role: item.person_role ?? '', person_photo: item.person_photo ?? null, rating: item.rating ?? 5,
    metrics: item.metrics?.length ? item.metrics : [{ label: '', value: '' }], body: item.body ?? '', places: item.places ?? Object.keys(places), done_on: item.done_on ?? '' });
  const [galleryOpen, setGalleryOpen] = useState(false);
  const [galleryUrls, setGalleryUrls] = useState<string[]>(item.urls?.gallery ?? []);
  const T = f.data.type; const has = (...ts: string[]) => ts.includes(T);
  const save = () => item.id ? f.put(r('admin.showcase.update', { item: item.id })) : f.post(r('admin.showcase.store'));
  const E = f.errors as any;

  return <div className="max-w-4xl">
    <Title>{item.id ? 'Edit work' : 'Add work'}</Title>
    <PageHeader back={r('admin.showcase')} title={item.id ? 'Edit work' : 'Add to Our work'} sub={HELP[T]} actions={<Button loading={f.processing} onClick={save} icon="check">Save</Button>} />
    {!item.id && <div className="grid gap-2 sm:grid-cols-3 lg:grid-cols-5 mb-6">{Object.entries(types).map(([k, l]: any) => <ChoiceTile key={k} on={T === k} onClick={() => f.setData('type', k)} icon={ICON[k]} title={l.split(' (')[0]} />)}</div>}

    <div className="grid gap-5 lg:grid-cols-[1fr_300px]">
      <div className="space-y-5 min-w-0">
        <Card className="space-y-4">
          {has('reel', 'case_study', 'photo') && <Field label={T === 'case_study' ? 'Case study title' : 'Title'} error={E.title} optional={T !== 'case_study'} help={T === 'case_study' ? 'e.g. “How a 2-table café got 400 walk-ins in a week”' : undefined}><Input value={f.data.title} onChange={(e: any) => f.setData('title', e.target.value)} /></Field>}
          {has('reel', 'review') && <Field label={T === 'review' ? 'Their reel / video review (optional)' : 'Reel or video link'} error={E.reel_url} help="Instagram reel/post or YouTube link"><Input type="url" value={f.data.reel_url} onChange={(e: any) => f.setData('reel_url', e.target.value)} placeholder="https://www.instagram.com/reel/…" /></Field>}
          {has('review') && <>
            <Field label="What they said" error={E.quote}><Textarea rows={4} value={f.data.quote} onChange={(e: any) => f.setData('quote', e.target.value)} maxLength={1500} /></Field>
            <div className="grid sm:grid-cols-2 gap-4"><Field label="Name" error={E.person_name}><Input value={f.data.person_name} onChange={(e: any) => f.setData('person_name', e.target.value)} /></Field>
              <Field label="Role" optional><Input value={f.data.person_role} onChange={(e: any) => f.setData('person_role', e.target.value)} placeholder="Owner, Sharma Sweets" /></Field></div>
            <Field label="Rating"><div className="flex gap-1">{[1, 2, 3, 4, 5].map((n) => <button key={n} type="button" onClick={() => f.setData('rating', n)} className="text-2xl" aria-label={`${n} stars`}><I n="star" className={n <= f.data.rating ? 'text-accent' : 'text-linestrong'} /></button>)}</div></Field>
            <Field label="Their photo" optional><ImageField value={f.data.person_photo} url={item.urls?.person_photo} onChange={(p) => f.setData('person_photo', p)} aspect="aspect-square" /></Field>
          </>}
          {has('reel', 'review', 'case_study', 'brand', 'photo') && <div className="grid sm:grid-cols-2 gap-4">
            <Field label="Brand / business name" error={E.brand_name} optional={!has('case_study', 'brand')}><Input value={f.data.brand_name} onChange={(e: any) => f.setData('brand_name', e.target.value)} /></Field>
            {has('brand', 'case_study') && <Field label="Brand website / Instagram" optional error={E.brand_url}><Input type="url" value={f.data.brand_url} onChange={(e: any) => f.setData('brand_url', e.target.value)} placeholder="https://" /></Field>}
          </div>}
          {has('reel', 'review', 'case_study', 'brand') && <Field label="Brand logo" optional={T !== 'brand'} help="Transparent PNG or SVG looks best. No logo? The name is shown as a neat word-mark."><ImageField value={f.data.brand_logo} url={item.urls?.brand_logo} onChange={(p) => f.setData('brand_logo', p)} aspect="aspect-[3/1]" /></Field>}
        </Card>

        {has('reel', 'case_study', 'photo') && <Card className="space-y-4">
          <Field label={T === 'photo' ? 'Photo' : 'Cover image'} error={E.cover} optional={T !== 'photo'} help={T === 'reel' ? 'A still from the reel (9:16). If empty, the creator’s photo is used.' : undefined}><ImageField value={f.data.cover} url={item.urls?.cover} onChange={(p) => f.setData('cover', p)} aspect={T === 'reel' ? 'aspect-[9/16] max-w-[160px]' : 'aspect-video'} /></Field>
          {has('reel', 'case_study') && <div className="grid sm:grid-cols-2 gap-4">
            <Field label="Creator on Kuyoto (username)" optional help="Links to their profile"><Input prefix="@" value={f.data.creator_username} onChange={(e: any) => f.setData('creator_username', e.target.value.replace('@', ''))} /></Field>
            <Field label="…or creator name" optional><Input value={f.data.creator_name} onChange={(e: any) => f.setData('creator_name', e.target.value)} /></Field></div>}
          {has('reel', 'case_study', 'review') && <div className="grid sm:grid-cols-3 gap-4">
            <Field label="City" optional><Input value={f.data.city} onChange={(e: any) => f.setData('city', e.target.value)} /></Field>
            <Field label="Category" optional><Input value={f.data.category} onChange={(e: any) => f.setData('category', e.target.value)} placeholder="Food, Salon…" /></Field>
            <Field label="When" optional><Input type="date" value={f.data.done_on} onChange={(e: any) => f.setData('done_on', e.target.value)} /></Field></div>}
          {has('reel', 'case_study') && <Field label="Results (numbers)" help="e.g. 48K · views, 3.2× · walk-ins, 120 · orders. First one shows on the card.">
            <div className="space-y-2">{f.data.metrics.map((m: any, i: number) => <div key={i} className="grid grid-cols-[110px_1fr_auto] gap-2">
              <Input value={m.value} onChange={(e: any) => f.setData('metrics', f.data.metrics.map((x: any, j: number) => j === i ? { ...x, value: e.target.value } : x))} placeholder="48K" />
              <Input value={m.label} onChange={(e: any) => f.setData('metrics', f.data.metrics.map((x: any, j: number) => j === i ? { ...x, label: e.target.value } : x))} placeholder="views" />
              <button type="button" className="btn-icon" onClick={() => f.setData('metrics', f.data.metrics.filter((_: any, j: number) => j !== i))} aria-label="Remove"><I n="xmark" /></button></div>)}
              {f.data.metrics.length < 6 && <Button size="sm" variant="soft" icon="plus" onClick={() => f.setData('metrics', [...f.data.metrics, { label: '', value: '' }])}>Add a number</Button>}</div></Field>}
        </Card>}

        {T === 'case_study' && <Card className="space-y-4">
          <Field label="The story" help="Suggested: The business · What we planned · What the creator made · What happened after"><RichEditor value={f.data.body} onChange={(v) => f.setData('body', v)} /></Field>
          <Field label="Gallery" optional><div className="flex flex-wrap gap-2">{galleryUrls.map((u, i) => <div key={i} className="relative size-20 rounded-md overflow-hidden border border-line"><img src={u} alt="" className="size-full object-cover" />
            <button type="button" onClick={() => { f.setData('gallery', f.data.gallery.filter((_: any, j: number) => j !== i)); setGalleryUrls(galleryUrls.filter((_, j) => j !== i)); }} className="absolute top-1 right-1 size-6 grid place-items-center rounded-full bg-black/60 text-white text-xs" aria-label="Remove"><I n="xmark" /></button></div>)}
            {f.data.gallery.length < 12 && <button type="button" onClick={() => setGalleryOpen(true)} className="size-20 grid place-items-center rounded-md border-2 border-dashed border-linestrong text-muted hover:border-brand"><I n="plus" /></button>}</div>
            <MediaPicker open={galleryOpen} onClose={() => setGalleryOpen(false)} onPick={(m) => { f.setData('gallery', [...f.data.gallery, m.path]); setGalleryUrls([...galleryUrls, m.url]); }} /></Field>
          <Field label="Client quote for this case (optional)"><Textarea rows={3} value={f.data.quote} onChange={(e: any) => f.setData('quote', e.target.value)} /></Field>
          {f.data.quote && <div className="grid sm:grid-cols-2 gap-4"><Field label="Who said it"><Input value={f.data.person_name} onChange={(e: any) => f.setData('person_name', e.target.value)} /></Field><Field label="Role" optional><Input value={f.data.person_role} onChange={(e: any) => f.setData('person_role', e.target.value)} /></Field></div>}
        </Card>}
      </div>

      <aside className="space-y-4">
        <Card className="space-y-4">
          <Field label="Status"><Select value={f.data.status} onChange={(e: any) => f.setData('status', e.target.value)} options={{ published: 'Published', draft: 'Draft (hidden)' }} /></Field>
          <Toggle checked={f.data.is_featured} onChange={(v) => f.setData('is_featured', v)} label="Featured" help="Shown first everywhere" />
          <Field label="Show on" help="Untick a place to keep it off that page."><div className="space-y-1">{Object.entries(places).map(([k, l]: any) => <Check key={k} checked={f.data.places.includes(k)} onChange={(v: boolean) => f.setData('places', v ? [...f.data.places, k] : f.data.places.filter((x: string) => x !== k))} label={l} />)}</div></Field>
          <Field label="Order" help="Lower = earlier"><Input type="number" value={f.data.sort} onChange={(e: any) => f.setData('sort', Number(e.target.value))} /></Field>
        </Card>
        <Button className="w-full" size="lg" loading={f.processing} onClick={save} icon="check">Save</Button>
      </aside>
    </div>
  </div>;
}
