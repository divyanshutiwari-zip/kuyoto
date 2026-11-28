import { Link, useForm } from '@inertiajs/react';
import AuthFrame from '@/Layouts/AuthFrame';
import { Button, Field, Input, Title } from '@/Components/ui';
import { useT } from '@/lib/i18n';

export default function ForgotPassword({ role }: any) {
  const t = useT();
  const f = useForm({ email: '' });
  return <AuthFrame role={role}>
    <Title>{t('auth.reset_title', 'Reset password')}</Title>
    <h1 className="font-display text-3xl font-extrabold">{t('auth.reset_title', 'Reset password')}</h1>
    <p className="text-muted mt-1.5">{t('auth.reset_text', 'We’ll email you a link to set a new password.')}</p>
    <form onSubmit={(e) => { e.preventDefault(); f.post(`/forgot-password/${role}`); }} className="space-y-4 mt-7">
      <Field label={t('form.email', 'Email')} error={f.errors.email}><Input type="email" autoFocus value={f.data.email} onChange={(e: any) => f.setData('email', e.target.value)} required /></Field>
      <Button type="submit" size="lg" className="w-full" loading={f.processing}>{t('auth.send_link', 'Send reset link')}</Button>
    </form>
    <p className="text-center text-sm text-muted mt-8"><Link href={role === 'creator' ? '/creator/login' : '/login'} className="text-brandink">{t('auth.back_login', 'Back to log in')}</Link></p>
  </AuthFrame>;
}
ForgotPassword.layout = null;
