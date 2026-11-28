import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Avatar, Badge, Button, Card, Check, Field, I, Input, Modal, PageHeader, Select, Tabs, Title } from '@/Components/ui';
import { confirm } from '@/lib/swal';
import { r } from '@/lib/route';

export default function Staff({ staff, roles, catalog, presets = [] }: any) {
  const [tab, setTab] = useState('staff');
  const [edit, setEdit] = useState<any>(null);
  const [role, setRole] = useState<any>(null);
  return <>
    <Title>Staff & roles</Title>
    <PageHeader title="Staff & roles" sub="Give your team exactly the access they need. The owner (superadmin) always has full access." actions={tab === 'staff' ? <Button icon="user-plus" onClick={() => setEdit({ name: '', email: '', password: '', roles: [], extra: [], status: 'active' })}>Add staff</Button> : <Button icon="plus" onClick={() => setRole({ name: '', permissions: [] })}>New role</Button>} />
    <Tabs value={tab} onChange={setTab} tabs={[{ value: 'staff', label: 'Staff', count: staff.length }, { value: 'roles', label: 'Roles', count: roles.length }]} className="mb-5" />
    {tab === 'staff' && <Card pad={false} className="overflow-x-auto"><table className="table-k"><thead><tr><th>Person</th><th>Roles</th><th>2FA</th><th>Status</th><th>Last login</th><th /></tr></thead>
      <tbody>{staff.map((a: any) => <tr key={a.id}><td><div className="flex items-center gap-3"><Avatar name={a.name} size={32} /><div><div className="font-medium">{a.name} {a.is_super && <Badge tone="brand">Owner</Badge>}</div><div className="text-xs text-muted">{a.email}</div></div></div></td>
        <td>{a.is_super ? 'Everything' : <>{a.roles.join(', ') || <span className="text-muted">none</span>}{a.extra?.length > 0 && <span className="ml-1.5 badge badge-info">+{a.extra.length} custom</span>}</>}</td><td>{a.twofa ? <I n="circle-check" className="text-success" /> : <span className="text-warning text-xs">not set</span>}</td><td><Badge tone={a.status === 'active' ? 'brand' : 'muted'}>{a.status}</Badge></td><td className="text-muted">{a.last_login ?? '—'}</td>
        <td className="text-right whitespace-nowrap"><Button size="sm" variant="ghost" onClick={() => setEdit({ ...a, password: '' })}>Edit</Button>{a.twofa && <Button size="sm" variant="ghost" onClick={async () => (await confirm('Reset 2FA?', 'They will set it up again on next login.')) && router.post(r('admin.staff.reset2fa', { admin: a.id }), {}, { preserveScroll: true })}>Reset 2FA</Button>}</td></tr>)}</tbody></table></Card>}
    {tab === 'roles' && presets.length > 0 && <Card className="mb-4"><h2 className="font-display font-bold">Add from template</h2><p className="text-sm text-muted mt-0.5 mb-4">One click creates a ready role (HR, Sales, Developer, SEO…). You can edit it afterwards — tick or untick any module.</p>
      <div className="grid gap-2.5 sm:grid-cols-2 xl:grid-cols-3">{presets.map((p: any) => <div key={p.key} className="rounded-md border border-line p-3 flex gap-3">
        <span className="size-10 shrink-0 grid place-items-center rounded-xl bg-brand/12 text-brandink"><I n={p.icon} /></span>
        <div className="min-w-0 flex-1"><div className="font-semibold flex items-center gap-2">{p.name}{p.exists && <Badge tone="brand">added</Badge>}</div><p className="text-xs text-muted mt-0.5 leading-snug">{p.about}</p>
          <Button size="sm" variant={p.exists ? 'ghost' : 'soft'} className="mt-2" icon={p.exists ? 'rotate' : 'plus'} onClick={() => router.post(r('admin.roles.preset'), { key: p.key }, { preserveScroll: true })}>{p.exists ? 'Reset to template' : `Add (${p.count} permissions)`}</Button></div></div>)}</div></Card>}
    {tab === 'roles' && <div className="grid gap-3 md:grid-cols-2">{roles.map((x: any) => <Card key={x.id}><div className="flex justify-between"><h2 className="font-display font-bold">{x.name}</h2><div className="flex gap-1"><Button size="sm" variant="soft" onClick={() => setRole(x)}>Edit</Button>
      <Button size="sm" variant="ghost" icon="trash" onClick={async () => (await confirm(`Delete role ${x.name}?`, '', { danger: true })) && router.delete(r('admin.roles.destroy', { role: x.id }), { preserveScroll: true })} /></div></div>
      <p className="text-sm text-muted mt-2">{x.permissions.length} permissions · {staff.filter((a: any) => a.roles.includes(x.name)).length} people</p>
      <div className="mt-2 flex flex-wrap gap-1">{Object.entries(catalog).filter(([, perms]: any) => Object.keys(perms).some((k) => x.permissions.includes(k))).map(([g]) => <span key={g} className="badge badge-muted">{g}</span>)}</div></Card>)}</div>}
    {edit && <StaffModal a={edit} roles={roles} catalog={catalog} onClose={() => setEdit(null)} />}
    {role && <RoleModal role={role} catalog={catalog} onClose={() => setRole(null)} />}
  </>;
}

function StaffModal({ a, roles, catalog, onClose }: any) {
  const f = useForm<any>({ name: a.name, email: a.email, password: '', roles: a.roles ?? [], extra: a.extra ?? [], status: a.status ?? 'active' });
  const [custom, setCustom] = useState((a.extra ?? []).length > 0);
  const fromRoles = new Set(roles.filter((x: any) => f.data.roles.includes(x.name)).flatMap((x: any) => x.permissions));
  const save = () => a.id ? f.put(r('admin.staff.update', { admin: a.id }), { preserveScroll: true, onSuccess: onClose }) : f.post(r('admin.staff.store'), { preserveScroll: true, onSuccess: onClose });
  return <Modal open onClose={onClose} title={a.id ? 'Edit staff' : 'Add staff'} footer={<Button loading={f.processing} onClick={save}>Save</Button>}>
    <div className="space-y-4">
      <Field label="Name" error={f.errors.name}><Input value={f.data.name} onChange={(e: any) => f.setData('name', e.target.value)} /></Field>
      <Field label="Email" error={f.errors.email}><Input type="email" value={f.data.email} onChange={(e: any) => f.setData('email', e.target.value)} /></Field>
      <Field label={a.id ? 'New password (optional)' : 'Password'} error={f.errors.password} help="12+ chars, upper, lower, number, symbol"><Input type="password" value={f.data.password} onChange={(e: any) => f.setData('password', e.target.value)} autoComplete="new-password" /></Field>
      {!a.is_super && <Field label="Roles" help="A person can have more than one role (e.g. SEO + Content editor)."><div className="flex flex-wrap gap-3">{roles.map((x: any) => <Check key={x.id} checked={f.data.roles.includes(x.name)} onChange={(v: boolean) => f.setData('roles', v ? [...f.data.roles, x.name] : f.data.roles.filter((y: string) => y !== x.name))} label={x.name} />)}</div></Field>}
      {!a.is_super && <div className="rounded-md border border-line">
        <button type="button" onClick={() => setCustom(!custom)} className="w-full flex items-center justify-between p-3 text-sm font-semibold">Custom access for this person {f.data.extra.length > 0 && <span className="badge badge-info">{f.data.extra.length} extra</span>}<I n={custom ? 'chevron-up' : 'chevron-down'} className="text-xs text-muted" /></button>
        {custom && <div className="px-3 pb-3 space-y-3 max-h-[42vh] overflow-y-auto"><p className="text-xs text-muted">Give modules on top of the roles above — only for this person. Greyed ticks already come from a role.</p>
          {Object.entries(catalog).map(([g, perms]: any) => <div key={g}><div className="text-xs font-bold text-muted mb-1">{g}</div><div className="grid sm:grid-cols-2 gap-x-3">{Object.entries(perms).map(([p, l]: any) => fromRoles.has(p)
            ? <Check key={p} checked onChange={() => {}} label={<span className="text-sm text-muted">{l}</span>} className="opacity-60 pointer-events-none" />
            : <Check key={p} checked={f.data.extra.includes(p)} onChange={(v: boolean) => f.setData('extra', v ? [...f.data.extra, p] : f.data.extra.filter((x: string) => x !== p))} label={<span className="text-sm">{l}</span>} />)}</div></div>)}</div>}
      </div>}
      {a.id && <Field label="Status"><Select value={f.data.status} onChange={(e: any) => f.setData('status', e.target.value)} options={['active', 'disabled']} /></Field>}
    </div>
  </Modal>;
}

function RoleModal({ role, catalog, onClose }: any) {
  const f = useForm<any>({ name: role.name, permissions: role.permissions ?? [] });
  const toggle = (p: string, v: boolean) => f.setData('permissions', v ? [...f.data.permissions, p] : f.data.permissions.filter((x: string) => x !== p));
  const save = () => role.id ? f.put(r('admin.roles.update', { role: role.id }), { preserveScroll: true, onSuccess: onClose }) : f.post(r('admin.roles.store'), { preserveScroll: true, onSuccess: onClose });
  return <Modal open onClose={onClose} title={role.id ? `Role: ${role.name}` : 'New role'} size="xl" footer={<Button loading={f.processing} onClick={save}>Save role</Button>}>
    <Field label="Role name" error={f.errors.name}><Input value={f.data.name} onChange={(e: any) => f.setData('name', e.target.value)} placeholder="e.g. Content editor" /></Field>
    <div className="grid gap-4 sm:grid-cols-2 mt-5">{Object.entries(catalog).map(([g, perms]: any) => <div key={g} className="rounded-md border border-line p-3">
      <div className="flex justify-between items-center mb-2 gap-2"><b className="text-sm">{g}</b><span className="flex gap-1 text-[11px]">{[['Full', (k: string) => true], ['View', (k: string) => /\.view$/.test(k)], ['None', () => false]].map(([lbl, keep]: any) => <button key={lbl} type="button" className="px-2 h-6 rounded-full bg-surface2 hover:bg-line" onClick={() => { const keys = Object.keys(perms); f.setData('permissions', [...f.data.permissions.filter((x: string) => !keys.includes(x)), ...keys.filter(keep)]); }}>{lbl}</button>)}</span></div>
      <div className="space-y-1.5">{Object.entries(perms).map(([p, l]: any) => <Check key={p} checked={f.data.permissions.includes(p)} onChange={(v: boolean) => toggle(p, v)} label={<span className="text-sm">{l} <code className="text-[10px] text-muted">{p}</code></span>} />)}</div></div>)}</div>
  </Modal>;
}
