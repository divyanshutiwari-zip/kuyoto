import { useForm } from '@inertiajs/react';
import AuthFrame from '@/Layouts/AuthFrame';
import { Button, Field, Input, Title } from '@/Components/ui';
import { useT } from '@/lib/i18n';

export default function ResetPassword({ role, token, email }: any) {
  const t = useT();
  const f = useForm({ token, email, password: '', password_confirmation: '' });
  return <AuthFrame role={role}>
    <Title>{t('auth.new_password', 'Choose a new password')}</Title>
    <h1 className="font-display text-3xl font-extrabold">{t('auth.new_password', 'Choose a new password')}</h1>
    <form onSubmit={(e) => { e.preventDefault(); f.post(`/reset-password/${role}`); }} className="space-y-4 mt-7">
      <Field label={t('form.email', 'Email')} error={f.errors.email}><Input type="email" value={f.data.email} onChange={(e: any) => f.setData('email', e.target.value)} required /></Field>
      <Field label={t('auth.password', 'New password')} error={f.errors.password}><Input type="password" autoFocus value={f.data.password} onChange={(e: any) => f.setData('password', e.target.value)} autoComplete="new-password" required /></Field>
      <Field label={t('auth.password_again', 'Repeat password')}><Input type="password" value={f.data.password_confirmation} onChange={(e: any) => f.setData('password_confirmation', e.target.value)} autoComplete="new-password" required /></Field>
      <Button type="submit" size="lg" className="w-full" loading={f.processing}>{t('auth.save_password', 'Save password')}</Button>
    </form>
  </AuthFrame>;
}
ResetPassword.layout = null;
