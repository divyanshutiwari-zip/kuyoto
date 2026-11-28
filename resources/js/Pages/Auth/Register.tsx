import { Link, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AuthFrame, { pickRole, RoleTickets } from '@/Layouts/AuthFrame';
import { Button, Check, Field, I, Input, Segmented, Select, Title } from '@/Components/ui';
import { ChipSelect, CityPicker, Turnstile } from '@/Components/forms';
import { useT } from '@/lib/i18n';

export default function Register({ role, google, invite, referral, categories, brandTypes, side }: any) {
  const t = useT();
  const { app } = usePage().props as any;
  const creator = role === 'creator';
  const [step, setStep] = useState(1);
  const [cityLabel, setCityLabel] = useState('');
  const f = useForm<any>({ name: '', email: '', phone: '', password: '', city_id: '', category_id: '', username: '', gender: '', business_name: '', brand_type: 'local_business', terms: false, marketing: false, invite: invite || '', ref: referral || '', company: '' });
  const pwOk = f.data.password.length >= 8 && /\d/.test(f.data.password) && /[a-z]/i.test(f.data.password);
  const step1 = f.data.name && f.data.email && pwOk;
  const submit = (e: any) => { e.preventDefault(); if (step === 1) { if (step1) setStep(2); return; } f.post(creator ? '/creator/register' : '/register', { onError: (er) => { if (er.email || er.password || er.name || er.phone) setStep(1); } }); };
  return <AuthFrame side={side} role={role}>
    <Title>{t('auth.create', 'Create an account')}</Title>
    <RoleTickets role={role} onPick={(r) => pickRole(r, 'register')} brandLabel={t('auth.as_brand', 'I’m a brand')} creatorLabel={t('auth.as_creator', 'I’m a creator')} />
    <div className="flex items-center gap-2 text-xs text-muted mb-3"><span className={step >= 1 ? 'text-brandink font-semibold' : ''}>{t('auth.step_account', 'Account')}</span><span className="h-px w-6 bg-line" /><span className={step >= 2 ? 'text-brandink font-semibold' : ''}>{creator ? t('auth.step_creator', 'Your niche') : t('auth.step_business', 'Your business')}</span></div>
    <h1 className="font-display text-3xl font-extrabold" style={{ letterSpacing: '-.035em' }}>{creator ? t('auth.creator_title', 'Start getting booked') : t('auth.brand_title', 'Book local creators')}</h1>
    <p className="text-muted mt-1.5">{creator ? t('auth.creator_free', 'Free forever. Takes 2 minutes.') : t('auth.brand_free', 'Free to join. Pay only when you book.')}</p>

    {google && step === 1 && <><a href={`/auth/google/${role}`} className="btn btn-outline w-full mt-7 h-12"><I n="google" brand />{t('auth.google', 'Continue with Google')}</a>
      <div className="my-6 flex items-center gap-3 text-xs text-muted"><span className="h-px flex-1 bg-line" />{t('auth.or', 'or')}<span className="h-px flex-1 bg-line" /></div></>}

    <form onSubmit={submit} className={`space-y-4 ${google && step === 1 ? '' : 'mt-7'}`}>
      {step === 1 ? <>
        <Field label={creator ? t('auth.full_name', 'Your name') : t('auth.your_name', 'Your name')} error={f.errors.name}><Input autoFocus value={f.data.name} onChange={(e: any) => f.setData('name', e.target.value)} autoComplete="name" required /></Field>
        <Field label={t('form.email', 'Email')} error={f.errors.email}><Input type="email" value={f.data.email} onChange={(e: any) => f.setData('email', e.target.value)} autoComplete="email" required /></Field>
        <Field label={t('form.phone', 'WhatsApp number')} error={f.errors.phone} optional help={t('auth.phone_help', 'For booking alerts. Never shown publicly.')}><Input inputMode="numeric" prefix="+91" value={f.data.phone} onChange={(e: any) => f.setData('phone', e.target.value.replace(/\D/g, '').slice(0, 10))} autoComplete="tel-national" /></Field>
        <Field label={t('auth.password', 'Password')} error={f.errors.password} help={<span className={pwOk ? 'text-success' : ''}>{t('auth.pw_rule', 'At least 8 characters with a letter and a number')}</span>}>
          <Input type="password" value={f.data.password} onChange={(e: any) => f.setData('password', e.target.value)} autoComplete="new-password" required /></Field>
        <Button type="submit" size="lg" className="w-full" disabled={!step1}>{t('auth.continue', 'Continue')}</Button>
      </> : <>
        {creator ? <>
          <Field label={t('auth.username', 'Username')} error={f.errors.username} help={t('auth.username_help', 'Your profile link: kuyoto.in/@:u', { u: f.data.username || 'yourname' })}>
            <Input prefix="@" value={f.data.username} onChange={(e: any) => f.setData('username', e.target.value.toLowerCase().replace(/[^a-z0-9_.]/g, '').slice(0, 30))} required autoFocus /></Field>
          <Field label={t('auth.main_category', 'What do you create?')} error={f.errors.category_id}><ChipSelect options={categories.map((c: any) => ({ value: c.id, label: c.name, icon: c.icon }))} value={f.data.category_id} onChange={(v) => f.setData('category_id', v)} /></Field>
        </> : <>
          <Field label={t('auth.business_name', 'Business name')} error={f.errors.business_name}><Input value={f.data.business_name} onChange={(e: any) => f.setData('business_name', e.target.value)} required autoFocus /></Field>
          <Field label={t('auth.business_type', 'Type of business')} error={f.errors.brand_type}><Select value={f.data.brand_type} onChange={(e: any) => f.setData('brand_type', e.target.value)} options={brandTypes} /></Field>
        </>}
        <Field label={creator ? t('auth.your_city', 'Your city or town') : t('auth.business_city', 'Where is your business?')} error={f.errors.city_id}><CityPicker label={cityLabel} onChange={(id, it) => { f.setData('city_id', id ?? ''); setCityLabel(it?.name ?? ''); }} /></Field>
        <Check checked={f.data.terms} onChange={(v: boolean) => f.setData('terms', v)} label={<span>{t('auth.agree', 'I agree to the')} <a href="/terms" target="_blank" rel="noopener" className="underline" onClick={(e) => e.stopPropagation()}>{t('nav.terms', 'Terms')}</a> & <a href="/privacy" target="_blank" rel="noopener" className="underline" onClick={(e) => e.stopPropagation()}>{t('nav.privacy', 'Privacy policy')}</a></span>} />
        {f.errors.terms && <p className="field-error">{f.errors.terms}</p>}
        <Check checked={f.data.marketing} onChange={(v: boolean) => f.setData('marketing', v)} label={t('auth.marketing', 'Send me tips and offers on WhatsApp')} />
        <input value={f.data.company} onChange={(e) => f.setData('company', e.target.value)} className="hidden" tabIndex={-1} />
        <Turnstile siteKey={app.turnstile} onToken={(tk) => f.setData('cf-turnstile-response' as any, tk)} resetKey={f.processing || !f.hasErrors ? 0 : JSON.stringify(f.errors)} />
        <div className="flex gap-2"><Button variant="ghost" onClick={() => setStep(1)} icon="arrow-left">{t('common.back', 'Back')}</Button>
          <Button type="submit" size="lg" className="flex-1" loading={f.processing} disabled={!f.data.city_id || !f.data.terms || (creator ? !f.data.username || !f.data.category_id : !f.data.business_name)}>{t('auth.create_btn', 'Create account')}</Button></div>
      </>}
    </form>
    <p className="text-center text-sm text-muted mt-8">{t('auth.have_account', 'Already have an account?')} <Link href={creator ? '/creator/login' : '/login'} className="text-brandink font-semibold">{t('auth.login', 'Log in')}</Link></p>
  </AuthFrame>;
}
Register.layout = null;
