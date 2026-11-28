import { useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Alert, Button, Field, Input, Title } from '@/Components/ui';
import { r } from '@/lib/route';
import { AdminAuthFrame } from './Login';

export default function TwoFactorSetup({ secret, uri }: any) {
  const f = useForm({ code: '' });
  const [qr, setQr] = useState<string>('');
  useEffect(() => { import('qrcode').then((Q) => Q.toDataURL(uri, { margin: 1, width: 220 }).then(setQr)).catch(() => {}); }, [uri]);
  return <AdminAuthFrame><Title>Set up 2FA</Title>
    <h1 className="font-display text-2xl font-bold">Protect the control panel</h1><p className="text-sm text-muted mt-1">Scan with Google Authenticator, Authy or 1Password. 2FA is required for all staff.</p>
    <div className="mt-6 grid place-items-center rounded-md bg-white p-4">{qr ? <img src={qr} alt="QR code" className="size-[220px]" /> : <div className="size-[220px]" />}</div>
    <Alert tone="info" className="mt-4"><span className="text-xs">Can’t scan? Enter this key:</span><div className="font-mono text-sm break-all mt-1 select-all">{secret}</div></Alert>
    <form onSubmit={(e) => { e.preventDefault(); f.post(r('admin.2fa.setup')); }} className="space-y-4 mt-6">
      <Field label="Code from the app" error={f.errors.code}><Input inputMode="numeric" maxLength={6} value={f.data.code} onChange={(e: any) => f.setData('code', e.target.value.replace(/\D/g, ''))} className="text-center text-xl tracking-[.4em] font-semibold" /></Field>
      <Button type="submit" className="w-full" loading={f.processing} disabled={f.data.code.length !== 6}>Turn on 2FA</Button>
    </form>
  </AdminAuthFrame>;
}
TwoFactorSetup.layout = null;
