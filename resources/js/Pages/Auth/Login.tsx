import { Link, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AuthFrame, { pickRole, RoleTickets } from '@/Layouts/AuthFrame';
import { Button, Check, Field, I, Input, Segmented, Title } from '@/Components/ui';
import { Turnstile } from '@/Components/forms';
import { useT } from '@/lib/i18n';

export default function Login({ role, google, otp, copy, side, signup_open = true }: any) {
  const t = useT();
  const { app } = usePage().props as any;
  const [mode, setMode] = useState<'password' | 'otp'>('password');
  const [sent, setSent] = useState(false);
  const f = useForm({ email: '', password: '', remember: true });
  const o = useForm({ identifier: '', code: '', role, purpose: 'login' });
  const creator = role === 'creator';
  return <AuthFrame side={side} role={role}>
    <Title>{t('auth.login', 'Log in')}</Title>
    <RoleTickets role={role} onPick={(r) => pickRole(r, 'login')} brandLabel={t('auth.as_brand', 'I’m a brand')} creatorLabel={t('auth.as_creator', 'I’m a creator')} />
    <h1 className="font-display text-3xl font-extrabold" style={{ letterSpacing: '-.035em' }}>{copy?.title || t('auth.welcome_back', 'Welcome back')}</h1>
    <p className="text-muted mt-1.5">{copy?.subtitle || (creator ? t('auth.creator_sub', 'Your bookings and payouts are waiting.') : t('auth.brand_sub', 'Find and book creators in your city.'))}</p>

    {google && <><a href={`/auth/google/${role}`} className="btn btn-outline w-full mt-7 h-12"><I n="google" brand />{t('auth.google', 'Continue with Google')}</a>
      <div className="my-6 flex items-center gap-3 text-xs text-muted"><span className="h-px flex-1 bg-line" />{t('auth.or', 'or')}<span className="h-px flex-1 bg-line" /></div></>}

    {mode === 'password' ? <form onSubmit={(e) => { e.preventDefault(); f.post(creator ? '/creator/login' : '/login'); }} className={`space-y-4 ${google ? '' : 'mt-7'}`}>
      <Field label={creator ? t('auth.id_creator', 'Email, phone or username') : t('auth.id_brand', 'Email or phone')} error={f.errors.email}><Input autoFocus value={f.data.email} onChange={(e: any) => f.setData('email', e.target.value)} autoComplete="username" required /></Field>
      <Field label={<span className="flex justify-between w-full">{t('auth.password', 'Password')}<Link href={`/forgot-password/${role}`} className="text-brandink font-normal">{t('auth.forgot', 'Forgot?')}</Link></span>} error={f.errors.password}>
        <Input type="password" value={f.data.password} onChange={(e: any) => f.setData('password', e.target.value)} autoComplete="current-password" required /></Field>
      <Check checked={f.data.remember} onChange={(v: boolean) => f.setData('remember', v)} label={t('auth.remember', 'Keep me logged in')} />
      <Turnstile siteKey={app.turnstile} onToken={(tk) => f.setData('cf-turnstile-response' as any, tk)} resetKey={f.processing || !f.hasErrors ? 0 : JSON.stringify(f.errors)} />
      <Button type="submit" size="lg" className="w-full" loading={f.processing}>{t('auth.login', 'Log in')}</Button>
    </form>
      : <form onSubmit={(e) => { e.preventDefault(); if (!sent) { o.post('/otp/send', { preserveScroll: true, onSuccess: () => setSent(true) }); } else o.post('/otp/login'); }} className={`space-y-4 ${google ? '' : 'mt-7'}`}>
        <Field label={t('auth.phone_or_email', 'Phone or email')} error={o.errors.identifier}><Input autoFocus value={o.data.identifier} onChange={(e: any) => o.setData('identifier', e.target.value)} disabled={sent} required /></Field>
        {sent && <Field label={t('auth.code', '6-digit code')} error={o.errors.code} help={<button type="button" className="text-brandink" onClick={() => o.post('/otp/send', { preserveScroll: true })}>{t('auth.resend', 'Resend code')}</button>}>
          <Input inputMode="numeric" autoComplete="one-time-code" maxLength={6} value={o.data.code} onChange={(e: any) => o.setData('code', e.target.value.replace(/\D/g, ''))} className="tracking-[.5em] text-center text-lg font-semibold" autoFocus /></Field>}
        <Button type="submit" size="lg" className="w-full" loading={o.processing}>{sent ? t('auth.verify_login', 'Verify & log in') : t('auth.send_code', 'Send code')}</Button>
      </form>}
    {otp && <button onClick={() => { setMode(mode === 'otp' ? 'password' : 'otp'); setSent(false); }} className="w-full mt-4 text-sm text-muted hover:text-ink">{mode === 'otp' ? t('auth.use_password', 'Use password instead') : t('auth.use_otp', 'Log in with a one-time code')}</button>}
    {signup_open && <p className="text-center text-sm text-muted mt-8">{t('auth.new_here', 'New to Kuyoto?')} <Link href={creator ? '/creator/register' : '/register'} className="text-brandink font-semibold">{t('auth.create', 'Create an account')}</Link></p>}
  </AuthFrame>;
}
Login.layout = null;
