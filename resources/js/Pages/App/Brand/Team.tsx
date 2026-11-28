import { router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Avatar, Button, Card, Copy, Empty, Field, Input, Modal, PageHeader, Select, Title } from '@/Components/ui';
import { confirm } from '@/lib/swal';
import { useT } from '@/lib/i18n';

export default function Team({ members, seats, roles }: any) {
  const t = useT();
  const [open, setOpen] = useState(false);
  const created = (usePage().props as any).flash?.data;
  const label = (r: string) => ({ manager: t('team.manager', 'Manager — can do everything except team & password'), accountant: t('team.accountant', 'Accountant — can view, pay and download invoices'), viewer: t('team.viewer', 'Viewer — can only look') } as any)[r];
  const full = seats !== -1 && members.length >= Math.max(0, seats - 1);
  return <>
    <Title>{t('nav.team', 'Team')}</Title>
    <PageHeader title={t('nav.team', 'Team')} sub={t('team.sub', 'Give your staff their own login. They work inside this account — bookings, chats and invoices stay in one place.')}
      actions={<Button icon="user-plus" disabled={full} onClick={() => setOpen(true)}>{t('team.add', 'Add member')}</Button>} />
    {created?.password && <Alert tone="brand" className="mb-5" title={t('team.created', 'Member added — share these login details')}><div className="mt-2 flex flex-wrap items-center gap-2 font-mono text-sm"><span>{created.email}</span><span>·</span><span>{created.password}</span><Copy text={`${created.email} / ${created.password}`} /></div></Alert>}
    {full && <Alert tone="accent" className="mb-5" action={<Button href="/app/plan" size="sm" variant="soft">{t('plan.upgrade', 'Upgrade')}</Button>}>{t('team.full', 'Your plan includes :n seat(s) including you.', { n: seats })}</Alert>}
    {members.length === 0 ? <Empty icon="users" title={t('team.none', 'Just you for now')} text={t('team.none_text', 'Add a manager or an accountant when you need a hand.')} />
      : <Card pad={false}><ul className="divide-y divide-line">{members.map((m: any) => <li key={m.id} className="p-4 flex flex-wrap items-center gap-3">
        <Avatar name={m.name} size={40} /><div className="min-w-0 flex-1"><div className="font-medium truncate">{m.name}</div><div className="text-xs text-muted truncate">{m.email}{m.last && ` · ${m.last}`}</div></div>
        <Select className="w-auto h-9 text-sm" value={m.role} onChange={(e: any) => router.put(`/app/team/${m.id}`, { role: e.target.value }, { preserveScroll: true })} options={roles} />
        <Button size="sm" variant="ghost" className="text-danger" onClick={async () => { if (await confirm(t('team.remove_q', 'Remove :n?', { n: m.name }), t('team.remove_text', 'They will be signed out and cannot log in again.'), { danger: true })) router.delete(`/app/team/${m.id}`, { preserveScroll: true }); }}>{t('team.remove', 'Remove')}</Button></li>)}</ul></Card>}
    <Card className="mt-5"><h2 className="font-semibold mb-2">{t('team.roles', 'What each role can do')}</h2><ul className="space-y-1 text-sm text-muted">{roles.map((r: string) => <li key={r}>• {label(r)}</li>)}</ul></Card>
    {open && <Add onClose={() => setOpen(false)} roles={roles} />}
  </>;
}

function Add({ onClose, roles }: any) {
  const t = useT();
  const f = useForm({ name: '', email: '', role: 'viewer' });
  return <Modal open onClose={onClose} title={t('team.add', 'Add member')} footer={<><Button variant="ghost" onClick={onClose}>{t('common.cancel', 'Cancel')}</Button><Button loading={f.processing} onClick={() => f.post('/app/team', { preserveScroll: true, onSuccess: onClose })}>{t('team.add', 'Add member')}</Button></>}>
    <div className="space-y-4">
      <Field label={t('auth.your_name', 'Name')} error={f.errors.name}><Input value={f.data.name} onChange={(e: any) => f.setData('name', e.target.value)} /></Field>
      <Field label="Email" error={f.errors.email}><Input type="email" value={f.data.email} onChange={(e: any) => f.setData('email', e.target.value)} /></Field>
      <Field label={t('team.role', 'Role')}><Select value={f.data.role} onChange={(e: any) => f.setData('role', e.target.value)} options={roles} /></Field>
      <p className="text-xs text-muted">{t('team.pw_note', 'We create a password and show it once. They can change it after logging in.')}</p>
    </div>
  </Modal>;
}
