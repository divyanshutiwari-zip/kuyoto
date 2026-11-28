import { useForm } from '@inertiajs/react';
import KMark from '@/Components/KMark';
import Logo from '@/Components/Logo';
import Flash from '@/Components/Flash';
import { Button, Field, I, Input, Title } from '@/Components/ui';
import { r } from '@/lib/route';

export const AdminAuthFrame = ({ children }: any) => <div className="min-h-screen grid place-items-center p-4 bg-bg">
  <Flash /><div className="w-full max-w-sm"><div className="flex items-center gap-3 mb-8"><KMark size={40} motion="intro" className="text-ink" /><div><Logo className="h-6" href={null} /><span className="badge badge-muted mt-1">Control</span></div></div><div className="card k-ticket p-6" style={{ ['--at' as any]: '64px' }}>{children}</div></div></div>;

export default function AdminLogin() {
  const f = useForm({ email: '', password: '' });
  return <AdminAuthFrame><Title>Sign in</Title>
    <h1 className="font-display text-2xl font-bold">Sign in</h1><p className="text-sm text-muted mt-1">Authorised staff only. Every attempt is logged.</p>
    <form onSubmit={(e) => { e.preventDefault(); f.post(r('admin.login')); }} className="space-y-4 mt-6">
      <Field label="Email" error={f.errors.email}><Input type="email" autoFocus autoComplete="username" value={f.data.email} onChange={(e: any) => f.setData('email', e.target.value)} required /></Field>
      <Field label="Password"><Input type="password" autoComplete="current-password" value={f.data.password} onChange={(e: any) => f.setData('password', e.target.value)} required /></Field>
      <Button type="submit" className="w-full" loading={f.processing} icon="lock">Continue</Button>
    </form></AdminAuthFrame>;
}
AdminLogin.layout = null;
