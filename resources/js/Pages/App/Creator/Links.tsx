import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Button, Card, Copy, Empty, Field, I, Input, Modal, PageHeader, Title, Toggle } from '@/Components/ui';
import { confirm } from '@/lib/swal';
import { useT } from '@/lib/i18n';

const ICONS = ['link', 'instagram', 'youtube', 'whatsapp', 'store', 'cart-shopping', 'music', 'video', 'camera', 'globe'];

export default function Links({ links, url, max }: any) {
  const t = useT();
  const [edit, setEdit] = useState<any>(null);
  const move = (i: number, d: number) => { const ids = links.map((l: any) => l.id); const j = i + d; if (j < 0 || j >= ids.length) return; [ids[i], ids[j]] = [ids[j], ids[i]]; router.post('/creator/links/sort', { ids }, { preserveScroll: true }); };
  return <>
    <Title>{t('nav.links', 'Link in bio')}</Title>
    <PageHeader title={t('nav.links', 'Link in bio')} sub={t('links.sub', 'One link for your Instagram bio: your Kuyoto booking button plus anything else you want to share.')}
      actions={links.length < max && <Button icon="plus" onClick={() => setEdit({})}>{t('links.add', 'Add link')}</Button>} />
    <Card className="mb-5"><div className="text-sm text-muted mb-2">{t('links.your', 'Your page')}</div>
      <div className="flex flex-col sm:flex-row gap-2"><div className="input flex items-center font-mono text-sm min-w-0"><span className="truncate">{url}</span></div><Copy text={url} label={t('ref.copy_link', 'Copy link')} className="h-11" /><Button href={url} external variant="soft" icon="arrow-up-right-from-square">{t('links.open', 'Open')}</Button></div></Card>
    {links.length === 0 ? <Empty icon="link" title={t('links.none', 'No extra links yet')} text={t('links.none_text', 'Your page already has a “Book me” button. Add your YouTube, shop or WhatsApp channel here.')} />
      : <ul className="space-y-2">{links.map((l: any, i: number) => <li key={l.id} className="card p-3 sm:p-4 flex items-center gap-3">
        <span className="size-10 shrink-0 grid place-items-center rounded-full bg-surface2"><I n={l.icon || 'link'} brand={['instagram', 'youtube', 'whatsapp'].includes(l.icon)} /></span>
        <div className="min-w-0 flex-1"><div className="font-medium truncate">{l.label} {!l.is_active && <Badge tone="muted">{t('links.hidden', 'Hidden')}</Badge>}</div><div className="text-xs text-muted truncate">{l.url}</div></div>
        <span className="text-xs text-muted tabular-nums shrink-0 hidden min-[360px]:block">{l.clicks} {t('links.clicks', 'clicks')}</span>
        <div className="flex shrink-0"><button className="btn-icon size-8" aria-label="Up" onClick={() => move(i, -1)}><I n="arrow-up" /></button><button className="btn-icon size-8" aria-label="Down" onClick={() => move(i, 1)}><I n="arrow-down" /></button>
          <button className="btn-icon size-8" aria-label="Edit" onClick={() => setEdit(l)}><I n="pen" /></button></div></li>)}</ul>}
    {edit && <LinkModal link={edit} onClose={() => setEdit(null)} />}
  </>;
}

function LinkModal({ link, onClose }: any) {
  const t = useT();
  const f = useForm<any>({ id: link.id ?? null, label: link.label ?? '', url: link.url ?? 'https://', icon: link.icon ?? 'link', is_active: link.is_active ?? true });
  return <Modal open onClose={onClose} title={link.id ? t('links.edit', 'Edit link') : t('links.add', 'Add link')}
    footer={<>{link.id && <Button variant="ghost" className="mr-auto text-danger" onClick={async () => { if (await confirm(t('common.delete_q', 'Delete?'))) router.delete(`/creator/links/${link.id}`, { preserveScroll: true, onSuccess: onClose }); }}>{t('common.delete', 'Delete')}</Button>}
      <Button variant="ghost" onClick={onClose}>{t('common.cancel', 'Cancel')}</Button><Button loading={f.processing} onClick={() => f.post('/creator/links', { preserveScroll: true, onSuccess: onClose })}>{t('common.save', 'Save')}</Button></>}>
    <div className="space-y-4">
      <Field label={t('links.label', 'Button text')} error={f.errors.label}><Input value={f.data.label} maxLength={80} onChange={(e: any) => f.setData('label', e.target.value)} placeholder="My YouTube channel" /></Field>
      <Field label={t('links.url', 'Link')} error={f.errors.url}><Input type="url" inputMode="url" value={f.data.url} onChange={(e: any) => f.setData('url', e.target.value)} /></Field>
      <Field label={t('links.icon', 'Icon')}><div className="flex flex-wrap gap-2">{ICONS.map((ic) => <button key={ic} type="button" onClick={() => f.setData('icon', ic)} className={`size-10 grid place-items-center rounded-full border ${f.data.icon === ic ? 'border-brand bg-brand/10 text-brandink' : 'border-line'}`} aria-label={ic}><I n={ic} brand={['instagram', 'youtube', 'whatsapp'].includes(ic)} /></button>)}</div></Field>
      <Toggle checked={f.data.is_active} onChange={(v) => f.setData('is_active', v)} label={t('links.show', 'Show on my page')} />
    </div>
  </Modal>;
}
