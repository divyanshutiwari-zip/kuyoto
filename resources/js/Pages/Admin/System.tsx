import { router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Button, Card, Check, Copy, Field, I, Input, PageHeader, Title } from '@/Components/ui';
import { confirm } from '@/lib/swal';
import { r } from '@/lib/route';
import { useAdmin } from '@/Layouts/AdminShell';

export default function System({ health, env, warnings, keys, apiEnabled, upi, updates }: any) {
  const { can } = useAdmin();
  const { flash } = usePage().props as any;
  const f = useForm({ name: '', abilities: ['creators.read'] });
  return <>
    <Title>System</Title>
    <PageHeader title="System" sub={`v${env.version} · ${env.app_env} · PHP ${env.php} · Laravel ${env.laravel}`} actions={<><Button size="sm" variant="ghost" href={r('admin.r.index', { resource: 'audit-log' })} icon="clipboard-list">Audit log</Button><Button size="sm" variant="ghost" href={r('admin.r.index', { resource: 'webhook' })} icon="satellite-dish">Webhooks</Button>
      {can('settings.edit') && <Button size="sm" variant="soft" icon="broom" onClick={() => router.post(r('admin.system.cache'), {}, { preserveScroll: true })}>Clear caches</Button>}</>} />
    {warnings.map((w: string) => <Alert key={w} tone="warning" className="mb-3">{w}</Alert>)}
    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 mb-6">{Object.entries(health).map(([k, h]: any) => <Card key={k} className="p-4"><div className="flex items-center justify-between"><span className="font-medium">{k}</span><Badge tone={h.ok ? 'brand' : 'danger'} icon={h.ok ? 'circle-check' : 'circle-xmark'}>{h.ok ? `${h.ms} ms` : 'error'}</Badge></div><div className="text-xs text-muted mt-1.5 break-words">{h.detail}</div></Card>)}</div>
    {upi?.active && <Card className="mb-6"><h2 className="font-display font-bold mb-1">UPI Gateway</h2><p className="text-sm text-muted mb-4">Paste these two things in your gateway dashboard. UPI IDs themselves are added and changed there (Payment accounts).</p>
      <div className="grid gap-3 sm:grid-cols-2"><div><div className="field-label">Webhook URL (API &amp; Webhooks)</div><div className="flex gap-2"><Input readOnly value={upi.webhook} className="font-mono text-xs" /><Copy text={upi.webhook} /></div></div>
        <div><div className="field-label">Allowed redirect domain (Settings)</div><div className="flex gap-2"><Input readOnly value={upi.return_host ?? ''} className="font-mono text-xs" /><Copy text={upi.return_host ?? ''} /></div></div></div>
      <div className="mt-4 flex flex-wrap gap-2 text-sm"><Badge tone={upi.open ? 'accent' : 'muted'}>{upi.open} payment(s) waiting for confirmation</Badge>{upi.pending_refunds > 0 && <Badge tone="danger">{upi.pending_refunds} refund(s) to send by UPI yourself</Badge>}</div></Card>}
    {updates && <Updates u={updates} />}
    <Card><h2 className="font-display font-bold mb-1">Partner API keys</h2><p className="text-sm text-muted mb-4">Read-only API at /api/v1. {apiEnabled ? 'Enabled.' : 'Turn on the “api_access” flag to enable.'}</p>
      {flash?.data?.plain_key && <Alert tone="brand" className="mb-4" title="Copy this key now — it won’t be shown again"><div className="flex gap-2 mt-2"><Input readOnly value={flash.data.plain_key} className="font-mono text-xs" /><Copy text={flash.data.plain_key} /></div></Alert>}
      <table className="table-k"><tbody>{keys.map((k: any) => <tr key={k.id}><td className="font-medium">{k.name}</td><td className="font-mono text-xs">••••{k.last_four}</td><td className="text-xs">{(k.abilities || []).join(', ')}</td><td className="text-muted text-xs">{k.last_used ?? 'never used'}</td>
        <td className="text-right">{k.revoked ? <Badge>revoked</Badge> : <Button size="sm" variant="ghost" onClick={async () => (await confirm('Revoke key?', '', { danger: true })) && router.post(r('admin.system.keys.revoke', { key: k.id }), {}, { preserveScroll: true })}>Revoke</Button>}</td></tr>)}</tbody></table>
      <form onSubmit={(e) => { e.preventDefault(); f.post(r('admin.system.keys'), { preserveScroll: true, onSuccess: () => f.reset() }); }} className="mt-4 flex flex-wrap items-end gap-3">
        <Field label="Key name"><Input value={f.data.name} onChange={(e: any) => f.setData('name', e.target.value)} placeholder="Partner agency" /></Field>
        <div className="flex flex-wrap gap-x-4 gap-y-2 pb-2.5">{['creators.read', 'categories.read', 'locations.read'].map((a) => <Check key={a} checked={f.data.abilities.includes(a)} onChange={(v: boolean) => f.setData('abilities', v ? [...f.data.abilities, a] : f.data.abilities.filter((x: string) => x !== a))} label={a} />)}</div>
        <Button type="submit" disabled={!f.data.name} loading={f.processing}>Create key</Button></form></Card>
  </>;
}

/** One-click update: upload the release ZIP (or fetch it from your update URL), confirm with password. Rollback any time. */
function Updates({ u }: any) {
  const { errors } = usePage().props as any;
  const up = useForm<any>({ zip: null });
  const [pw, setPw] = useState('');
  const [busy, setBusy] = useState(false);
  const apply = () => { setBusy(true); router.post(r('admin.system.update.apply'), { password: pw }, { preserveScroll: true, onFinish: () => { setBusy(false); setPw(''); } }); };
  const rollback = async (name: string) => {
    const p = await confirm('Roll back to this backup?', 'Files go back to how they were before that update. Enter your password.', { input: 'password', confirm: 'Roll back', danger: true });
    if (p) router.post(r('admin.system.update.rollback'), { backup: name, password: p }, { preserveScroll: true });
  };
  return <Card className="mb-6">
    <div className="flex flex-wrap items-center justify-between gap-2"><h2 className="font-display font-bold">Update Kuyoto</h2><Badge tone="brand">Installed v{u.current}</Badge></div>
    <p className="text-sm text-muted mt-1 mb-4">Upload a Kuyoto update ZIP — code, libraries, languages and new settings are installed and the database is upgraded. Your .env, uploads and data are never touched. A backup is made first.</p>
    {!u.super ? <Alert tone="info">Only a superadmin can install updates.</Alert> : <>
      {u.pending ? <Alert tone="brand" title={`Ready: v${u.pending.version} (${u.pending.files} files)`}>
        {u.pending.notes && <p className="text-sm mb-2 whitespace-pre-line">{u.pending.notes}</p>}
        <div className="flex flex-wrap gap-2 items-end mt-2"><Field label="Your password" error={errors?.password}><Input type="password" value={pw} onChange={(e: any) => setPw(e.target.value)} className="w-56" /></Field>
          <Button onClick={apply} loading={busy} disabled={!pw} icon="rocket">Install now</Button></div>
      </Alert> : <form onSubmit={(e) => { e.preventDefault(); up.post(r('admin.system.update.upload'), { forceFormData: true, preserveScroll: true }); }} className="flex flex-wrap items-end gap-2">
        <Field label="Update ZIP" error={errors?.zip}><input type="file" accept=".zip" onChange={(e) => up.setData('zip', e.target.files?.[0] ?? null)} className="text-sm" /></Field>
        <Button type="submit" disabled={!up.data.zip} loading={up.processing} icon="upload">Upload & check</Button>
        {u.url && <Button variant="outline" icon="cloud-arrow-down" onClick={() => router.post(r('admin.system.update.upload'), { from_url: true }, { preserveScroll: true })}>Download latest</Button>}
      </form>}
      {errors?.update && <Alert tone="danger" className="mt-3">{errors.update}</Alert>}
      {u.backups.length > 0 && <div className="mt-5"><div className="text-sm font-semibold mb-2">Backups (roll back)</div>
        <table className="table-k"><tbody>{u.backups.slice(0, 8).map((b: any) => <tr key={b.name}><td className="font-mono text-xs">{b.name}</td><td className="text-xs text-muted">{b.size} MB · {b.at}</td>
          <td className="text-right"><Button size="sm" variant="ghost" icon="rotate-left" onClick={() => rollback(b.name)}>Roll back</Button></td></tr>)}</tbody></table></div>}
      {u.history.length > 0 && <div className="mt-4 text-xs text-muted">Last update: v{u.history[0].from} → v{u.history[0].version} on {u.history[0].at}</div>}
    </>}
  </Card>;
}
