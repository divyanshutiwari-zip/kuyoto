import { router, useForm } from '@inertiajs/react';
import { AdminField } from '@/Components/admin/Fields';
import { Button, Card, I, PageHeader, Title } from '@/Components/ui';
import { confirm } from '@/lib/swal';
import { r } from '@/lib/route';

const LOCALES = { en: 'English', hi: 'हिन्दी' };

export default function ResourceForm({ meta, values, id, canEdit, actions }: any) {
  const f = useForm<any>(values);
  const submit = (e: any) => { e.preventDefault(); id ? f.put(r('admin.r.update', { resource: meta.slug, id }), { preserveScroll: true }) : f.post(r('admin.r.store', { resource: meta.slug })); };
  const del = async () => { if (await confirm(`Delete this ${meta.singular.toLowerCase()}?`, 'This cannot be undone.', { danger: true, confirm: 'Delete' })) router.delete(r('admin.r.destroy', { resource: meta.slug, id })); };
  const act = async (a: any) => { if (a.confirm && !(await confirm(a.confirm, '', { danger: a.tone === 'danger' }))) return; router.post(r('admin.r.action', { resource: meta.slug, id, action: a.key }), {}, { preserveScroll: true }); };
  const readonly = !canEdit || meta.readOnly;
  return <>
    <Title>{id ? `${meta.singular} #${id}` : `New ${meta.singular}`}</Title>
    <PageHeader back={r('admin.r.index', { resource: meta.slug })} title={id ? `${meta.singular} #${id}` : `New ${meta.singular.toLowerCase()}`}
      actions={<>{actions?.map((a: any) => <Button key={a.key} size="sm" variant={a.tone === 'danger' ? 'danger' : 'soft'} icon={a.icon} onClick={() => act(a)}>{a.label}</Button>)}
        {id && canEdit && meta.canDelete && <Button size="sm" variant="ghost" icon="trash" onClick={del}>Delete</Button>}</>} />
    <form onSubmit={submit} className="max-w-4xl">
      <Card><fieldset disabled={readonly} className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        {meta.fields.map((fd: any) => <AdminField key={fd.name} f={fd} value={f.data[fd.name]} onChange={(v) => f.setData(fd.name, v)} error={f.errors[fd.name] || f.errors[fd.name + '.en']} locales={LOCALES} values={f.data} />)}
      </fieldset></Card>
      {!readonly && <div className="sticky bottom-0 z-10 mt-4 flex justify-end gap-2 rounded-md border border-line bg-elevated/95 backdrop-blur p-3"><Button variant="ghost" href={r('admin.r.index', { resource: meta.slug })}>Cancel</Button><Button type="submit" loading={f.processing} icon="check">{id ? 'Save changes' : 'Create'}</Button></div>}
      {Object.keys(f.errors).length > 0 && <p className="text-sm text-danger mt-3"><I n="circle-exclamation" /> Please fix the highlighted fields.</p>}
    </form>
  </>;
}
