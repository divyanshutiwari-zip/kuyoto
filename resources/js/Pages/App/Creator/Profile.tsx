import { usePhotoCheck } from '@/lib/photoCheck';
import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Button, Card, Field, I, Input, PageHeader, Progress, Select, Textarea, Title, Toggle } from '@/Components/ui';
import { ChipSelect, CityPicker, ImageInput } from '@/Components/forms';
import { confirm } from '@/lib/swal';
import { useT } from '@/lib/i18n';

export default function CreatorProfile({ me, socials, audience, blocks, categories, languages, platforms, photoRules, maxCategories }: any) {
  const faceCheck = usePhotoCheck('face');
  const coverCheck = usePhotoCheck('cover');
  const t = useT();
  const [city, setCity] = useState(me.city ?? '');
  const ph = useForm<any>({ photo: null, cover: null });
  const f = useForm<any>({ name: me.name, username: me.username, bio: me.bio ?? '', city_id: me.city_id, gender: me.gender ?? '', age_band: me.age_band ?? '', languages: me.languages, travel_radius_km: me.travel_radius_km ?? 0,
    categories: me.categories, primary: me.primary ?? me.categories[0] ?? '', work_cities: me.work_cities.map((c: any) => c.id), _method: 'put' });
  const [work, setWork] = useState<any[]>(me.work_cities);
  const soc = useForm<any>({ platform: 'instagram', handle: '', followers: '', er: '', proof: null });
  const aud = useForm<any>({ cities: audience?.cities?.length ? audience.cities : [{ city: '', pct: '' }], age: audience?.age ?? { '13-17': '', '18-24': '', '25-34': '', '35-44': '', '45+': '' }, gender: audience?.gender ?? { female: '', male: '' }, proof: null });
  const blk = useForm({ from: '', to: '', reason: '' });
  return <>
    <Title>{t('nav.profile', 'My profile')}</Title>
    <PageHeader title={t('nav.profile', 'My profile')} sub={<span className="flex items-center gap-3 mt-1"><Progress value={me.strength} className="w-32" /><span className="text-sm">{me.strength}% {t('ch.complete_short', 'complete')}</span></span>}
      actions={<Button href={me.url} variant="outline" icon="eye">{t('nav.view_profile', 'View public profile')}</Button>} />
    <div className="grid gap-6 lg:grid-cols-[1fr_360px] items-start">
      <div className="space-y-6 min-w-0">
        <Card id="photo"><h2 className="font-display text-lg font-bold mb-4">{t('prof.photos', 'Photos')}</h2>
          <div className="grid sm:grid-cols-[160px_1fr] gap-4">
            <Field label={t('prof.face', 'Face photo')} error={ph.errors.photo}><ImageInput value={ph.data.photo ?? me.photo} onChange={(v) => ph.setData('photo', v)} aspect="aspect-[3/4]" check={faceCheck} /></Field>
            <Field label={t('prof.cover', 'Cover')} optional error={ph.errors.cover}><ImageInput value={ph.data.cover ?? me.cover} onChange={(v) => ph.setData('cover', v)} aspect="aspect-[3/1]" check={coverCheck} /></Field>
          </div>
          {photoRules && <p className="text-xs text-muted mt-3 whitespace-pre-line">{photoRules}</p>}
          {(ph.data.photo || ph.data.cover) && <Button className="mt-4" loading={ph.processing} onClick={() => ph.post('/creator/profile/photo', { forceFormData: true, preserveScroll: true, onSuccess: () => ph.reset() })}>{t('prof.save_photos', 'Save photos')}</Button>}
        </Card>
        <Card id="bio"><h2 className="font-display text-lg font-bold mb-4">{t('prof.basics', 'Basics')}</h2>
          <form onSubmit={(e) => { e.preventDefault(); f.post('/creator/profile', { preserveScroll: true }); }} className="grid gap-4 sm:grid-cols-2">
            <Field label={t('auth.full_name', 'Name')} error={f.errors.name}><Input value={f.data.name} onChange={(e: any) => f.setData('name', e.target.value)} /></Field>
            <Field label={t('auth.username', 'Username')} error={f.errors.username} help={me.can_rename ? undefined : t('prof.rename_locked', 'Locked after your first booking')}><Input prefix="@" value={f.data.username} disabled={!me.can_rename} onChange={(e: any) => f.setData('username', e.target.value.toLowerCase().replace(/[^a-z0-9_.]/g, ''))} /></Field>
            <Field label={t('onc.bio', 'Bio')} error={f.errors.bio} className="sm:col-span-2" help={`${f.data.bio.length}/1000 · ${t('prof.no_contact', 'Contact details and handles are not allowed here.')}`}><Textarea rows={5} value={f.data.bio} onChange={(e: any) => f.setData('bio', e.target.value)} maxLength={1000} /></Field>
            <Field label={t('onc.categories', 'Niches')} error={f.errors.categories} className="sm:col-span-2"><ChipSelect multiple max={maxCategories} options={categories.filter((c: any) => !c.parent).map((c: any) => ({ value: c.id, label: c.name, icon: c.icon }))} value={f.data.categories} onChange={(v) => { f.setData('categories', v); if (!v.includes(f.data.primary)) f.setData('primary', v[0] ?? ''); }} /></Field>
            {f.data.categories.length > 1 && <Field label={t('prof.primary', 'Main niche')}><Select value={f.data.primary} onChange={(e: any) => f.setData('primary', Number(e.target.value))} options={categories.filter((c: any) => f.data.categories.includes(c.id)).map((c: any) => ({ value: c.id, label: c.name }))} /></Field>}
            <Field label={t('form.city', 'City')} error={f.errors.city_id}><CityPicker label={city} onChange={(id, it) => { f.setData('city_id', id); setCity(it?.name ?? ''); }} /></Field>
            <Field label={t('prof.travel', 'Will travel (km)')}><Input type="number" min={0} value={f.data.travel_radius_km} onChange={(e: any) => f.setData('travel_radius_km', Number(e.target.value))} /></Field>
            <Field label={t('prof.work_cities', 'Also available in')} optional className="sm:col-span-2"><CityPicker label="" onChange={(id, it) => { if (id && !f.data.work_cities.includes(id)) { f.setData('work_cities', [...f.data.work_cities, id]); setWork([...work, it]); } }} />
              <div className="flex flex-wrap gap-1.5 mt-2">{work.map((c) => <span key={c.id} className="chip h-7 text-xs">{c.name}<button type="button" onClick={() => { f.setData('work_cities', f.data.work_cities.filter((x: any) => x !== c.id)); setWork(work.filter((x) => x.id !== c.id)); }}><I n="xmark" /></button></span>)}</div></Field>
            <div id="details" className="contents">
              <Field label={t('dir.gender', 'Gender')}><Select value={f.data.gender} onChange={(e: any) => f.setData('gender', e.target.value)} placeholder="—" options={{ female: t('g.female', 'Female'), male: t('g.male', 'Male'), other: t('g.other', 'Other') }} /></Field>
              <Field label={t('onc.age', 'Age group')}><Select value={f.data.age_band} onChange={(e: any) => f.setData('age_band', e.target.value)} placeholder="—" options={['18-24', '25-34', '35-44', '45+']} /></Field>
              <Field label={t('dir.language', 'Languages')} className="sm:col-span-2"><ChipSelect multiple options={languages.map((l: string) => ({ value: l, label: l }))} value={f.data.languages} onChange={(v) => f.setData('languages', v)} /></Field>
            </div>
            <div className="sm:col-span-2"><Button type="submit" loading={f.processing}>{t('common.save', 'Save changes')}</Button></div>
          </form></Card>
        <Card id="socials"><h2 className="font-display text-lg font-bold mb-1">{t('onc.socials', 'Platforms')}</h2><p className="text-sm text-muted mb-4">{t('prof.socials_sub', 'Add a screenshot of your insights to get the verified tick faster.')}</p>
          <ul className="space-y-2 mb-5">{socials.map((s: any) => <li key={s.platform} className="flex items-center gap-3 rounded-md border border-line p-3"><span className="capitalize font-medium w-24">{s.platform}</span><span className="text-sm text-muted flex-1">@{s.handle} · {s.followers.toLocaleString('en-IN')}{s.er && ` · ${s.er}%`}</span>
            {s.verified ? <Badge tone="brand" icon="circle-check">{t('verify.done', 'Verified')}</Badge> : s.proof ? <Badge tone="accent">{t('verify.pending', 'In review')}</Badge> : null}
            <button className="btn-icon size-8" aria-label="Remove" onClick={async () => (await confirm(t('prof.remove_social', 'Remove :p?', { p: s.platform }), '', { danger: true })) && router.delete(`/creator/profile/socials/${s.platform}`, { preserveScroll: true })}><I n="trash" /></button></li>)}</ul>
          <div className="grid sm:grid-cols-[140px_1fr_120px_90px] gap-3 items-end">
            <Field label={t('verify.platform', 'Platform')}><Select value={soc.data.platform} onChange={(e: any) => soc.setData('platform', e.target.value)} options={platforms} /></Field>
            <Field label={t('verify.handle', 'Handle')} error={soc.errors.handle}><Input prefix="@" value={soc.data.handle} onChange={(e: any) => soc.setData('handle', e.target.value)} /></Field>
            <Field label={t('card.followers', 'Followers')} error={soc.errors.followers}><Input inputMode="numeric" value={soc.data.followers} onChange={(e: any) => soc.setData('followers', e.target.value.replace(/\D/g, ''))} /></Field>
            <Field label="ER %" optional><Input inputMode="decimal" value={soc.data.er} onChange={(e: any) => soc.setData('er', e.target.value)} /></Field>
          </div>
          <div className="flex flex-wrap items-center gap-3 mt-3"><label className="btn btn-soft btn-sm cursor-pointer"><I n="image" />{soc.data.proof ? soc.data.proof.name : t('prof.proof', 'Insights screenshot')}<input type="file" accept="image/*" className="sr-only" onChange={(e) => soc.setData('proof', e.target.files?.[0] ?? null)} /></label>
            <Button size="sm" loading={soc.processing} disabled={!soc.data.handle || !soc.data.followers} onClick={() => soc.post('/creator/profile/socials', { forceFormData: true, preserveScroll: true, onSuccess: () => soc.reset() })}>{t('prof.save_platform', 'Save platform')}</Button></div>
        </Card>
        <Card><h2 className="font-display text-lg font-bold mb-1">{t('profile.audience', 'Audience')}</h2><p className="text-sm text-muted mb-4">{t('prof.aud_sub', 'From your Instagram/YouTube insights. Brands love local audiences.')}</p>
          <div className="space-y-2">{aud.data.cities.map((c: any, i: number) => <div key={i} className="flex gap-2"><Input placeholder={t('form.city', 'City')} value={c.city} onChange={(e: any) => aud.setData('cities', aud.data.cities.map((x: any, j: number) => j === i ? { ...x, city: e.target.value } : x))} />
            <Input className="w-24" suffix="%" inputMode="numeric" value={c.pct} onChange={(e: any) => aud.setData('cities', aud.data.cities.map((x: any, j: number) => j === i ? { ...x, pct: e.target.value.replace(/\D/g, '') } : x))} /></div>)}
            {aud.data.cities.length < 5 && <Button size="sm" variant="ghost" icon="plus" onClick={() => aud.setData('cities', [...aud.data.cities, { city: '', pct: '' }])}>{t('prof.add_city', 'Add city')}</Button>}</div>
          <div className="grid sm:grid-cols-2 gap-6 mt-4">
            <div><div className="field-label">{t('profile.age', 'Age')}</div><div className="grid grid-cols-5 gap-2">{Object.keys(aud.data.age).map((k) => <Field key={k} label={<span className="text-xs text-muted">{k}</span>}><Input inputMode="numeric" value={aud.data.age[k]} onChange={(e: any) => aud.setData('age', { ...aud.data.age, [k]: e.target.value.replace(/\D/g, '') })} className="px-2" /></Field>)}</div></div>
            <div><div className="field-label">{t('profile.gender', 'Gender')}</div><div className="grid grid-cols-2 gap-2">{Object.keys(aud.data.gender).map((k) => <Field key={k} label={<span className="text-xs text-muted capitalize">{k}</span>}><Input inputMode="numeric" suffix="%" value={aud.data.gender[k]} onChange={(e: any) => aud.setData('gender', { ...aud.data.gender, [k]: e.target.value.replace(/\D/g, '') })} /></Field>)}</div></div>
          </div>
          <Button className="mt-4" size="sm" loading={aud.processing} onClick={() => { aud.transform((d: any) => ({ ...d, cities: d.cities.filter((c: any) => c.city && c.pct), _method: 'put' })); aud.post('/creator/profile/audience', { forceFormData: true, preserveScroll: true }); }}>{t('common.save', 'Save')}</Button>
        </Card>
      </div>
      <aside className="space-y-4 lg:sticky lg:top-24">
        <Card><h2 className="font-display text-lg font-bold mb-3">{t('prof.availability', 'Availability')}</h2>
          <Toggle checked={me.vacation_mode} onChange={(v) => router.put('/creator/dashboard-prefs', { vacation: v }, { preserveScroll: true })} label={t('prof.vacation', 'Vacation mode')} help={t('prof.vacation_help', 'Pause new requests. Your profile stays visible.')} />
          <div className="mt-5 field-label">{t('prof.block', 'Block dates')}</div>
          <div className="grid grid-cols-2 gap-2"><Input type="date" value={blk.data.from} onChange={(e: any) => blk.setData('from', e.target.value)} /><Input type="date" value={blk.data.to} onChange={(e: any) => blk.setData('to', e.target.value)} /></div>
          <Input className="mt-2" placeholder={t('prof.reason', 'Reason (private)')} value={blk.data.reason} onChange={(e: any) => blk.setData('reason', e.target.value)} />
          <Button size="sm" variant="soft" className="mt-2" disabled={!blk.data.from || !blk.data.to} onClick={() => blk.post('/creator/profile/availability', { preserveScroll: true, onSuccess: () => blk.reset() })}>{t('prof.block_btn', 'Block')}</Button>
          {blocks.length > 0 && <ul className="mt-4 space-y-1.5 text-sm">{blocks.map((b: any) => <li key={b.id} className="flex justify-between"><span>{b.from} → {b.to}</span><button onClick={() => router.delete(`/creator/profile/availability/${b.id}`, { preserveScroll: true })} className="text-muted hover:text-danger" aria-label="Remove"><I n="xmark" /></button></li>)}</ul>}
        </Card>
        <Alert tone="info" icon="shield-halved">{t('prof.privacy', 'Your phone, email and handles are never shown publicly. Brands book you through Kuyoto.')}</Alert>
      </aside>
    </div>
  </>;
}
