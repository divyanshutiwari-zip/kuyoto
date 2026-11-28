import { Link, useForm } from '@inertiajs/react';
import { Button, Field, Input, Title } from '@/Components/ui';
import { r } from '@/lib/route';
import { AdminAuthFrame } from './Login';

export default function TwoFactor() {
  const f = useForm({ code: '' });
  return <AdminAuthFrame><Title>Two-factor</Title>
    <h1 className="font-display text-2xl font-bold">Enter your 6-digit code</h1><p className="text-sm text-muted mt-1">From your authenticator app.</p>
    <form onSubmit={(e) => { e.preventDefault(); f.post(r('admin.2fa')); }} className="space-y-4 mt-6">
      <Field error={f.errors.code}><Input autoFocus inputMode="numeric" autoComplete="one-time-code" maxLength={6} value={f.data.code} onChange={(e: any) => f.setData('code', e.target.value.replace(/\D/g, ''))} className="text-center text-2xl tracking-[.5em] font-semibold h-14" /></Field>
      <Button type="submit" className="w-full" loading={f.processing} disabled={f.data.code.length !== 6}>Verify</Button>
    </form>
    <div className="mt-4 text-center"><Link href={r('admin.logout')} method="post" as="button" className="text-sm text-muted hover:text-ink">Use another account</Link></div>
  </AdminAuthFrame>;
}
TwoFactor.layout = null;
