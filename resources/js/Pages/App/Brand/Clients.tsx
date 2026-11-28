import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Button, Card, Empty, Field, Input, Modal, PageHeader, Textarea, Title } from '@/Components/ui';
import { confirm } from '@/lib/swal';
import { rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function Clients({ clients }: any) {
  const t = useT();
  const [edit, setEdit] = useState<any>(null);
  return <>
    <Title>{t('nav.clients', 'Clients')}</Title>
    <PageHeader title={t('nav.clients', 'Clients')} sub={t('clients.sub', 'For agencies: tag each booking with a client, then see spend and results per client.')} actions={<Button icon="plus" onClick={() => setEdit({})}>{t('clients.add', 'Add client')}</Button>} />
    {clients.length === 0 ? <Empty icon="building" title={t('clients.none', 'No clients yet')} text={t('clients.none_text', 'Add a client, then pick it while booking a creator.')} />
      : <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">{clients.map((c: any) => <Card key={c.id}>
        <div className="flex items-start justify-between gap-3"><div className="min-w-0"><h2 className="font-display text-lg font-bold truncate">{c.name}</h2>{c.gstin && <div className="text-xs text-muted font-mono">{c.gstin}</div>}{c.contact && <div className="text-sm text-muted truncate">{c.contact}</div>}</div>
          <button className="btn-icon shrink-0" aria-label="Edit" onClick={() => setEdit(c)}><i className="fa-solid fa-pen" /></button></div>
        <dl className="mt-4 grid grid-cols-2 gap-3 text-sm"><div><dt className="text-muted">{t('clients.bookings', 'Paid bookings')}</dt><dd className="font-semibold tabular-nums">{c.bookings}</dd></div><div><dt className="text-muted">{t('clients.spend', 'Spend')}</dt><dd className="font-semibold tabular-nums">{rupees(c.spend)}</dd></div></dl>
        <Link href={`/app/reports?client=${c.id}`} className="mt-4 inline-block text-sm text-brandink">{t('clients.results', 'See results')} →</Link></Card>)}</div>}
    {edit && <Edit client={edit} onClose={() => setEdit(null)} />}
  </>;
}

function Edit({ client, onClose }: any) {
  const t = useT();
  const f = useForm<any>({ id: client.id ?? null, name: client.name ?? '', gstin: client.gstin ?? '', contact: client.contact ?? '', notes: client.notes ?? '' });
  return <Modal open onClose={onClose} title={client.id ? t('clients.edit', 'Edit client') : t('clients.add', 'Add client')}
    footer={<>{client.id && <Button variant="ghost" className="mr-auto text-danger" onClick={async () => { if (await confirm(t('common.delete_q', 'Delete?'))) router.delete(`/app/clients/${client.id}`, { preserveScroll: true, onSuccess: onClose }); }}>{t('common.delete', 'Delete')}</Button>}
      <Button variant="ghost" onClick={onClose}>{t('common.cancel', 'Cancel')}</Button><Button loading={f.processing} onClick={() => f.post('/app/clients', { preserveScroll: true, onSuccess: onClose })}>{t('common.save', 'Save')}</Button></>}>
    <div className="space-y-4">
      <Field label={t('clients.name', 'Client / brand name')} error={f.errors.name}><Input value={f.data.name} onChange={(e: any) => f.setData('name', e.target.value)} /></Field>
      <Field label="GSTIN" optional error={f.errors.gstin}><Input value={f.data.gstin} maxLength={15} onChange={(e: any) => f.setData('gstin', e.target.value.toUpperCase())} /></Field>
      <Field label={t('clients.contact', 'Contact person')} optional><Input value={f.data.contact} onChange={(e: any) => f.setData('contact', e.target.value)} /></Field>
      <Field label={t('clients.notes', 'Notes')} optional><Textarea rows={3} value={f.data.notes} onChange={(e: any) => f.setData('notes', e.target.value)} /></Field>
    </div>
  </Modal>;
}
