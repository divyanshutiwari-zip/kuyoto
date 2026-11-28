import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Avatar, Badge, Button, Card, Copy, Empty, Field, I, Input, Modal, PageHeader, Textarea, Title } from '@/Components/ui';
import { confirm } from '@/lib/swal';
import { rupees } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function Squads({ squads, max_members, min_price }: any) {
  const t = useT();
  const [open, setOpen] = useState(false);
  return <>
    <Title>{t('nav.squads', 'Squads')}</Title>
    <PageHeader title={t('nav.squads', 'Squads')} sub={t('squads.sub', 'Team up with other creators and sell one package together. Everyone gets their agreed share.')} actions={<Button icon="plus" onClick={() => setOpen(true)}>{t('squads.new', 'New squad')}</Button>} />
    {squads.length === 0 ? <Empty icon="people-group" title={t('squads.none', 'No squads yet')} text={t('squads.none_text', 'Example: “Lucknow food squad” — 3 food creators, one price, one brief.')} />
      : <div className="grid gap-4 md:grid-cols-2">{squads.map((s: any) => <Card key={s.id}>
        <div className="flex items-start justify-between gap-3"><div className="min-w-0"><h2 className="font-display text-lg font-bold truncate">{s.name}</h2><div className="text-sm text-muted">{rupees(s.price * 100)} {t('squads.total', 'total, split by share')}</div></div>
          <Badge tone={s.is_active ? 'brand' : 'muted'}>{s.is_active ? t('squads.live', 'Live') : t('squads.paused', 'Paused')}</Badge></div>
        <ul className="mt-4 space-y-2">{s.members.map((m: any) => <li key={m.id} className="flex items-center gap-3 text-sm"><Avatar src={m.avatar} name={m.name} size={32} /><span className="min-w-0 flex-1 truncate">{m.name} <span className="text-muted">@{m.username}</span></span>
          <b className="tabular-nums">{m.share}%</b>
          {m.status === 'invited' && m.me ? <span className="flex gap-1"><Button size="sm" onClick={() => router.post(`/creator/squads/members/${m.id}`, { accept: true }, { preserveScroll: true })}>{t('squads.join', 'Join')}</Button><Button size="sm" variant="ghost" onClick={() => router.post(`/creator/squads/members/${m.id}`, { accept: false }, { preserveScroll: true })}>{t('squads.decline', 'No')}</Button></span>
            : <Badge tone={m.status === 'accepted' ? 'brand' : m.status === 'declined' ? 'danger' : 'accent'}>{t('squads.st_' + m.status, m.status)}</Badge>}</li>)}</ul>
        <div className="mt-4 flex flex-wrap gap-2"><Copy text={s.url} label={t('squads.share', 'Copy squad link')} />
          {s.mine && <><Button size="sm" variant="soft" onClick={() => router.post(`/creator/squads/${s.slug}/toggle`, {}, { preserveScroll: true })}>{s.is_active ? t('squads.pause', 'Pause') : t('squads.resume', 'Resume')}</Button>
            <Button size="sm" variant="ghost" className="text-danger" onClick={async () => { if (await confirm(t('common.delete_q', 'Delete?'))) router.delete(`/creator/squads/${s.slug}`, { preserveScroll: true }); }}>{t('common.delete', 'Delete')}</Button></>}</div>
      </Card>)}</div>}
    {open && <NewSquad onClose={() => setOpen(false)} max={max_members} min={min_price} />}
  </>;
}

function NewSquad({ onClose, max, min }: any) {
  const t = useT();
  const f = useForm<any>({ name: '', description: '', price: '', my_share: 50, members: [{ username: '', share: 50 }] });
  const total = Number(f.data.my_share || 0) + f.data.members.reduce((a: number, m: any) => a + Number(m.share || 0), 0);
  const setM = (i: number, k: string, v: any) => f.setData('members', f.data.members.map((m: any, j: number) => j === i ? { ...m, [k]: v } : m));
  return <Modal open onClose={onClose} title={t('squads.new', 'New squad')} size="lg"
    footer={<><span className={`mr-auto text-sm ${Math.abs(total - 100) < 0.01 ? 'text-success' : 'text-danger'}`}>{t('squads.shares', 'Shares')}: {total}% / 100%</span><Button variant="ghost" onClick={onClose}>{t('common.cancel', 'Cancel')}</Button>
      <Button loading={f.processing} disabled={Math.abs(total - 100) > 0.01} onClick={() => f.post('/creator/squads', { preserveScroll: true, onSuccess: onClose })}>{t('squads.create', 'Create & invite')}</Button></>}>
    <div className="space-y-4">
      <Field label={t('squads.name', 'Squad name')} error={f.errors.name}><Input value={f.data.name} maxLength={80} onChange={(e: any) => f.setData('name', e.target.value)} placeholder="Lucknow food squad" /></Field>
      <Field label={t('squads.desc', 'What brands get')} optional><Textarea rows={3} value={f.data.description} onChange={(e: any) => f.setData('description', e.target.value)} placeholder={t('squads.desc_ph', '3 reels from 3 food creators in the same week.')} /></Field>
      <div className="grid sm:grid-cols-2 gap-4"><Field label={t('squads.price', 'Total rate for the squad (₹)')} error={f.errors.price} help={`${t('rates.min', 'Minimum')} ₹${min}`}><Input inputMode="numeric" prefix="₹" value={f.data.price} onChange={(e: any) => f.setData('price', e.target.value.replace(/\D/g, ''))} /></Field>
        <Field label={t('squads.my_share', 'My share %')}><Input inputMode="numeric" value={f.data.my_share} onChange={(e: any) => f.setData('my_share', e.target.value.replace(/[^\d.]/g, ''))} /></Field></div>
      <div className="space-y-2"><div className="text-sm font-medium">{t('squads.members', 'Other creators (their Kuyoto username)')}</div>
        {f.data.members.map((m: any, i: number) => <div key={i} className="grid grid-cols-[1fr_84px_auto] gap-2"><Input prefix="@" value={m.username} onChange={(e: any) => setM(i, 'username', e.target.value.toLowerCase())} placeholder="username" />
          <Input inputMode="numeric" value={m.share} onChange={(e: any) => setM(i, 'share', e.target.value.replace(/[^\d.]/g, ''))} aria-label="Share %" />
          <button type="button" className="btn-icon" disabled={f.data.members.length === 1} onClick={() => f.setData('members', f.data.members.filter((_: any, j: number) => j !== i))} aria-label="Remove"><I n="xmark" /></button></div>)}
        {f.data.members.length < max - 1 && <Button variant="soft" size="sm" icon="plus" onClick={() => f.setData('members', [...f.data.members, { username: '', share: 0 }])}>{t('common.add', 'Add')}</Button>}
        {(f.errors as any).members && <p className="text-sm text-danger">{(f.errors as any).members}</p>}</div>
    </div>
  </Modal>;
}
