import { usePhotoCheck } from '@/lib/photoCheck';
import { router, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { StickyAction } from '@/Components/app';
import { Alert, Button, Field, I, Input, Select, Textarea, Title } from '@/Components/ui';
import { ChipSelect, CityPicker, ImageInput } from '@/Components/forms';
import { cx, deliverableLabel } from '@/lib/format';
import { useT } from '@/lib/i18n';

/** 4 quick steps to a bookable profile: photo → niche → socials → first package. */
export default function CreatorOnboarding({ me, categories, languages, deliverables, photoRules }: any) {
  const faceCheck = usePhotoCheck('face');
  const t = useT();
  const [step, setStep] = useState(me.photo ? (me.socials.length ? (me.rates.length ? 3 : 3) : 2) : 0);
  const [city, setCity] = useState(me.city ?? '');
  const photo = useForm<any>({ photo: null });
  const prof = useForm<any>({ name: me.name, bio: me.bio ?? '', city_id: me.city_id, gender: me.gender ?? '', age_band: me.age_band ?? '', languages: me.languages, categories: me.categories, primary: me.primary ?? me.categories[0] ?? '', _method: 'put' });
  const soc = useForm<any>({ platform: 'instagram', handle: '', followers: '', er: '' });
  const rate = useForm<any>({ deliverable: 'reel', rate: '', delivery_days: 3, revisions: 1, usage_rights_days: 30 });
  const steps = [t('onc.photo', 'Photo'), t('onc.niche', 'About you'), t('onc.socials', 'Socials'), t('onc.package', 'First package')];
  const next = () => setStep((s) => s + 1);
  useEffect(() => { window.scrollTo({ top: 0, behavior: 'smooth' }); }, [step]);
  return <div className="max-w-2xl mx-auto">
    <Title>{t('onc.title', 'Set up your creator profile')}</Title>
    <ol className="flex gap-2 mb-6">{steps.map((s, i) => <li key={s} className="flex-1"><div className={cx('h-1.5 rounded-full', i <= step ? 'bg-brand' : 'bg-surface2')} /><div className={cx('text-xs mt-2', i === step ? 'text-ink font-semibold' : 'text-muted')}>{s}</div></li>)}</ol>
    {step === 0 && <section className="screen-in"><h1 className="font-display text-3xl font-extrabold">{t('onc.photo_title', 'Add a clear face photo')}</h1><p className="text-muted mt-1">{t('onc.photo_sub', 'Brands book faces they trust. Your photo appears on your card and in the homepage wall.')}</p>
      <div className="mt-6 grid sm:grid-cols-[200px_1fr] gap-6 items-start"><ImageInput className="w-full max-w-[220px] mx-auto sm:max-w-none" value={photo.data.photo ?? me.photo} onChange={(v) => photo.setData('photo', v)} aspect="aspect-[3/4]" check={faceCheck} label={t('onc.upload', 'Upload photo')} />
        <div><ul className="text-sm space-y-2">{(photoRules ? String(photoRules).split('\n') : [t('onc.r1', 'Your real face, looking at the camera'), t('onc.r2', 'Good light, no heavy filters'), t('onc.r3', 'No text, phone numbers or logos on the image')]).map((r: string, i: number) => <li key={i} className="flex gap-2"><I n="check" className="text-brand mt-1 text-xs" />{r}</li>)}</ul>
          {photo.errors.photo && <Alert tone="danger" className="mt-4">{photo.errors.photo}</Alert>}</div></div>
      <StickyAction className="mt-8 justify-end">{me.photo && <Button variant="ghost" onClick={next}>{t('common.skip', 'Skip')}</Button>}<Button disabled={!photo.data.photo} loading={photo.processing} onClick={() => photo.post('/creator/profile/photo', { forceFormData: true, preserveScroll: true, onSuccess: next })}>{t('auth.continue', 'Continue')}</Button></StickyAction></section>}
    {step === 1 && <section className="screen-in"><h1 className="font-display text-3xl font-extrabold">{t('onc.about_title', 'Tell brands about you')}</h1>
      <div className="mt-6 space-y-4">
        <Field label={t('onc.categories', 'Your niches (up to 3)')} error={prof.errors.categories}><ChipSelect multiple max={3} options={categories.filter((c: any) => !c.parent).map((c: any) => ({ value: c.id, label: c.name, icon: c.icon }))} value={prof.data.categories} onChange={(v) => { prof.setData('categories', v); if (!v.includes(prof.data.primary)) prof.setData('primary', v[0] ?? ''); }} /></Field>
        <Field label={t('onc.bio', 'Short bio')} error={prof.errors.bio} help={t('onc.bio_help', 'What you post, who watches, what you’re great at. No phone numbers or handles — they get hidden.')}><Textarea rows={4} value={prof.data.bio} onChange={(e: any) => prof.setData('bio', e.target.value)} maxLength={1000} /></Field>
        <div className="grid sm:grid-cols-3 gap-4"><Field label={t('form.city', 'City')} className="sm:col-span-3"><CityPicker label={city} onChange={(id, it) => { prof.setData('city_id', id); setCity(it?.name ?? ''); }} /></Field>
          <Field label={t('dir.gender', 'Gender')}><Select value={prof.data.gender} onChange={(e: any) => prof.setData('gender', e.target.value)} placeholder="—" options={{ female: t('g.female', 'Female'), male: t('g.male', 'Male'), other: t('g.other', 'Other') }} /></Field>
          <Field label={t('onc.age', 'Age group')}><Select value={prof.data.age_band} onChange={(e: any) => prof.setData('age_band', e.target.value)} placeholder="—" options={['18-24', '25-34', '35-44', '45+']} /></Field></div>
        <Field label={t('dir.language', 'Languages you create in')}><ChipSelect multiple options={languages.map((l: string) => ({ value: l, label: l }))} value={prof.data.languages} onChange={(v) => prof.setData('languages', v)} /></Field>
      </div>
      <StickyAction className="mt-8 justify-between"><Button variant="ghost" onClick={() => setStep(0)} icon="arrow-left">{t('common.back', 'Back')}</Button><Button loading={prof.processing} disabled={!prof.data.categories.length || !prof.data.city_id} onClick={() => prof.post('/creator/profile', { preserveScroll: true, onSuccess: next })}>{t('auth.continue', 'Continue')}</Button></StickyAction></section>}
    {step === 2 && <section className="screen-in"><h1 className="font-display text-3xl font-extrabold">{t('onc.socials_title', 'Connect your platforms')}</h1><p className="text-muted mt-1">{t('onc.socials_sub', 'Brands see the platform and follower count. Your handle stays private until a booking is paid.')}</p>
      {me.socials.length > 0 && <ul className="mt-4 space-y-2">{me.socials.map((s: any) => <li key={s.platform} className="chip"><I n="check" className="text-brand" /><span className="capitalize">{s.platform}</span> @{s.handle}</li>)}</ul>}
      <div className="mt-5 grid sm:grid-cols-[150px_1fr_140px] gap-3 items-end">
        <Field label={t('verify.platform', 'Platform')}><Select value={soc.data.platform} onChange={(e: any) => soc.setData('platform', e.target.value)} options={['instagram', 'youtube', 'facebook', 'moj', 'josh', 'sharechat']} /></Field>
        <Field label={t('verify.handle', 'Handle')} error={soc.errors.handle}><Input prefix="@" value={soc.data.handle} onChange={(e: any) => soc.setData('handle', e.target.value)} /></Field>
        <Field label={t('onc.followers', 'Followers')} error={soc.errors.followers}><Input inputMode="numeric" value={soc.data.followers} onChange={(e: any) => soc.setData('followers', e.target.value.replace(/\D/g, ''))} /></Field>
      </div>
      <Button variant="soft" size="sm" className="mt-3" icon="plus" loading={soc.processing} disabled={!soc.data.handle || !soc.data.followers} onClick={() => soc.post('/creator/profile/socials', { preserveScroll: true, onSuccess: () => { soc.reset(); router.reload({ only: ['me'] }); } })}>{t('onc.add_social', 'Add platform')}</Button>
      <StickyAction className="mt-8 justify-between"><Button variant="ghost" onClick={() => setStep(1)} icon="arrow-left">{t('common.back', 'Back')}</Button><Button onClick={next} disabled={!me.socials.length}>{t('auth.continue', 'Continue')}</Button></StickyAction></section>}
    {step === 3 && <section className="screen-in"><h1 className="font-display text-3xl font-extrabold">{t('onc.pkg_title', 'Your first package')}</h1><p className="text-muted mt-1">{t('onc.pkg_sub', 'Set what you charge. Brands see an all-inclusive price; you can add more packages later.')}</p>
      <div className="mt-6 grid sm:grid-cols-2 gap-4">
        <Field label={t('rates.deliverable', 'What')}><Select value={rate.data.deliverable} onChange={(e: any) => rate.setData('deliverable', e.target.value)} options={deliverables.map((d: string) => ({ value: d, label: deliverableLabel(d) }))} /></Field>
        <Field label={t('rates.your_rate', 'Your rate (you receive this minus commission)')} error={rate.errors.rate}><Input inputMode="numeric" prefix="₹" value={rate.data.rate} onChange={(e: any) => rate.setData('rate', e.target.value.replace(/\D/g, ''))} /></Field>
        <Field label={t('rates.days', 'Delivery in (days)')}><Input type="number" min={1} value={rate.data.delivery_days} onChange={(e: any) => rate.setData('delivery_days', Number(e.target.value))} /></Field>
        <Field label={t('rates.revisions', 'Revisions')}><Input type="number" min={0} max={5} value={rate.data.revisions} onChange={(e: any) => rate.setData('revisions', Number(e.target.value))} /></Field>
      </div>
      <StickyAction className="mt-8 justify-between"><Button variant="ghost" onClick={() => setStep(2)} icon="arrow-left">{t('common.back', 'Back')}</Button>
        <Button size="lg" loading={rate.processing} disabled={!rate.data.rate} onClick={() => rate.post('/creator/rates', { onSuccess: () => router.visit('/creator') })}>{t('onc.go_live', 'Go live')}</Button></StickyAction></section>}
  </div>;
}
