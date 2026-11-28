import { useForm } from '@inertiajs/react';
import { Button, Card, Field, I, Input, PageHeader, Select, Title } from '@/Components/ui';
import { r } from '@/lib/route';

export default function Account({ me, logins }: any) {
  const f = useForm({ name: me.name, theme: me.theme ?? 'dark', current_password: '', password: '', password_confirmation: '' });
  return <>
    <Title>My account</Title>
    <PageHeader title="My account" sub={me.email} />
    <div className="grid gap-6 lg:grid-cols-2 max-w-5xl">
      <Card><form onSubmit={(e) => { e.preventDefault(); f.put(r('admin.me.update'), { preserveScroll: true, onSuccess: () => f.reset('current_password', 'password', 'password_confirmation') }); }} className="space-y-4">
        <Field label="Name" error={f.errors.name}><Input value={f.data.name} onChange={(e: any) => f.setData('name', e.target.value)} /></Field>
        <Field label="Panel theme"><Select value={f.data.theme} onChange={(e: any) => f.setData('theme', e.target.value)} options={['dark', 'light', 'system']} /></Field>
        <hr className="border-line" />
        <Field label="Current password" error={f.errors.current_password}><Input type="password" value={f.data.current_password} onChange={(e: any) => f.setData('current_password', e.target.value)} /></Field>
        <Field label="New password" error={f.errors.password} help="12+ characters with upper, lower, number and symbol"><Input type="password" value={f.data.password} onChange={(e: any) => f.setData('password', e.target.value)} /></Field>
        <Field label="Repeat new password"><Input type="password" value={f.data.password_confirmation} onChange={(e: any) => f.setData('password_confirmation', e.target.value)} /></Field>
        <Button type="submit" loading={f.processing}>Save</Button>
      </form></Card>
      <Card><h2 className="font-display font-bold mb-3">Recent sign-ins</h2><ul className="divide-y divide-line text-sm">{logins.map((l: any, i: number) => <li key={i} className="py-2.5 flex justify-between gap-3"><span className="truncate"><I n={l.success ? 'circle-check' : 'circle-xmark'} className={l.success ? 'text-success' : 'text-danger'} /> {l.ip} <span className="text-muted">{l.user_agent?.slice(0, 40)}</span></span><span className="text-muted shrink-0">{new Date(l.created_at).toLocaleString('en-IN')}</span></li>)}</ul></Card>
    </div>
  </>;
}
