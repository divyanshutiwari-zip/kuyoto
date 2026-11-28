import { useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Alert, Button, Field, I, Input, Title } from '@/Components/ui';
import { ChipSelect, CityPicker, ImageInput } from '@/Components/forms';
import { ChoiceTile, StickyAction } from '@/Components/app';
import { cx } from '@/lib/format';
import { useT } from '@/lib/i18n';

const TYPE_ICON: Record<string, string> = { local_business: 'store', restaurant: 'utensils', d2c: 'box-open', agency: 'building', event: 'champagne-glasses', education: 'graduation-cap', other: 'shapes' };

/** 3 quick screens (like an app's first-run setup) instead of one long form. */
export default function BrandOnboarding({ me, categories, brandTypes }: any) {
  const t = useT();
  const [step, setStep] = useState(0);
  const [city, setCity] = useState(me.city ?? '');
  const f = useForm<any>({ name: me.name, business_name: me.business_name ?? '', brand_type: me.brand_type ?? 'local_business', category_id: me.category_id ?? '', city_id: me.city_id ?? '', website: me.website ?? '', gstin: me.gstin ?? '', phone: me.phone ?? '', logo: null, finish: true, _method: 'put' });
  useEffect(() => { window.scrollTo({ top: 0, behavior: 'smooth' }); }, [step]);
  const steps = [t('onb.s1', 'Your business'), t('onb.s2', 'City & category'), t('onb.s3', 'Contact')];
  const ok = step === 0 ? f.data.business_name.trim().length > 1 : step === 1 ? !!f.data.city_id : true;
  const save = () => f.post('/app/settings/profile', { forceFormData: true, onError: (e: any) => { if (e.business_name || e.brand_type || e.logo) setStep(0); else if (e.city_id || e.category_id) setStep(1); } });
  const types = Object.entries(brandTypes || {}) as [string, string][];

  return <div className="max-w-xl mx-auto">
    <Title>{t('onb.title', 'Set up your business')}</Title>
    <ol className="flex gap-2 mb-6">{steps.map((s, i) => <li key={s} className="flex-1"><div className={cx('h-1.5 rounded-full transition-colors', i <= step ? 'bg-brand' : 'bg-surface2')} /><div className={cx('text-[11px] mt-1.5', i === step ? 'text-ink font-semibold' : 'text-muted')}>{s}</div></li>)}</ol>

    {step === 0 && <section className="screen-in">
      <h1 className="font-display text-3xl font-extrabold leading-tight" style={{ letterSpacing: '-.035em' }}>{t('onb.h1', 'What’s your business called?')}</h1>
      <p className="text-muted mt-1.5">{t('onb.p1', 'Creators see this name and logo on every request you send.')}</p>
      <div className="mt-6 flex items-center gap-4"><ImageInput value={f.data.logo ?? me.logo} onChange={(v) => f.setData('logo', v)} className="size-20 shrink-0" round label={t('onb.logo_short', 'Logo')} /><p className="text-sm text-muted">{f.errors.logo && <span className="block text-danger mb-1">{f.errors.logo}</span>}{t('onb.logo', 'Square logo, at least 400px. Optional, but replies come faster with one.')}</p></div>
      <Field label={t('auth.business_name', 'Business name')} error={f.errors.business_name} className="mt-5"><Input value={f.data.business_name} onChange={(e: any) => f.setData('business_name', e.target.value)} placeholder={t('onb.name_ph', 'e.g. Sharma Sweets')} autoFocus /></Field>
      <div className="mt-5 text-sm font-medium mb-2">{t('auth.business_type', 'Type of business')}</div>
      <div className="grid gap-2.5 sm:grid-cols-2">{types.map(([k, label]) => <ChoiceTile key={k} on={f.data.brand_type === k} onClick={() => f.setData('brand_type', k)} icon={TYPE_ICON[k] ?? 'shapes'} title={label} />)}</div>
    </section>}

    {step === 1 && <section className="screen-in">
      <h1 className="font-display text-3xl font-extrabold leading-tight" style={{ letterSpacing: '-.035em' }}>{t('onb.h2', 'Where are you, and what do you sell?')}</h1>
      <p className="text-muted mt-1.5">{t('onb.p2', 'We show you creators from your own city first.')}</p>
      <Field label={t('form.city', 'City')} error={f.errors.city_id} className="mt-6"><CityPicker label={city} onChange={(id, it) => { f.setData('city_id', id); setCity(it?.name ?? ''); }} /></Field>
      <Field label={t('onb.category', 'What do you sell?')} className="mt-5" error={f.errors.category_id}><ChipSelect options={categories.map((c: any) => ({ value: c.id, label: c.name, icon: c.icon }))} value={f.data.category_id} onChange={(v) => f.setData('category_id', v)} /></Field>
    </section>}

    {step === 2 && <section className="screen-in">
      <h1 className="font-display text-3xl font-extrabold leading-tight" style={{ letterSpacing: '-.035em' }}>{t('onb.h3', 'How can we reach you?')}</h1>
      <p className="text-muted mt-1.5">{t('onb.p3', 'Booking alerts come on WhatsApp. Your number is never shown to creators.')}</p>
      <div className="mt-6 space-y-4">
        <Field label={t('form.phone', 'WhatsApp number')} error={f.errors.phone}><Input prefix="+91" inputMode="numeric" value={f.data.phone} onChange={(e: any) => f.setData('phone', e.target.value.replace(/\D/g, '').slice(0, 10))} /></Field>
        <Field label={t('settings.website', 'Website or Instagram')} optional error={f.errors.website}><Input inputMode="url" value={f.data.website} onChange={(e: any) => f.setData('website', e.target.value)} placeholder="https://" /></Field>
        <Field label="GSTIN" optional error={f.errors.gstin} help={t('onb.gst_help', 'Add it to get GST invoices with your number (input credit).')}><Input value={f.data.gstin} onChange={(e: any) => f.setData('gstin', e.target.value.toUpperCase())} /></Field>
      </div>
      {Object.keys(f.errors).length > 0 && <Alert tone="danger" className="mt-4">{Object.values(f.errors)[0] as string}</Alert>}
    </section>}

    <StickyAction className="mt-8">
      {step === 0 ? <Button href="/app" variant="ghost">{t('onb.later', 'Later')}</Button> : <Button variant="soft" icon="arrow-left" onClick={() => setStep(step - 1)}>{t('common.back', 'Back')}</Button>}
      {step < 2 ? <Button className="flex-1 sm:flex-none sm:ml-auto" disabled={!ok} iconRight="arrow-right" onClick={() => setStep(step + 1)}>{t('common.continue', 'Continue')}</Button>
        : <Button className="flex-1 sm:flex-none sm:ml-auto" loading={f.processing} onClick={save} icon="check">{t('onb.done', 'Save & find creators')}</Button>}
    </StickyAction>
    <p className="hidden lg:block text-xs text-muted mt-4"><I n="lock" /> {t('onb.private', 'Only your business name, logo and city are shown to creators.')}</p>
  </div>;
}
