import { router, useForm } from '@inertiajs/react';
import { Badge, Button, Card, Check, Field, PageHeader, Select, Textarea, Title } from '@/Components/ui';
import { cx, stateTone } from '@/lib/format';
import { r } from '@/lib/route';

export default function SupportShow({ ticket: t, replies, staff, macros }: any) {
  const f = useForm({ body: '', internal: false, status: '' });
  const meta = (k: string, v: any) => router.post(r('admin.support.reply', { ticket: t.public_id }), { [k]: v }, { preserveScroll: true });
  return <>
    <Title>{t.subject}</Title>
    <PageHeader back={r('admin.support')} title={t.subject} sub={<span className="flex gap-2 items-center"><Badge tone={stateTone(t.status)}>{t.status.replace('_', ' ')}</Badge><span className="text-sm">{t.requester.name} · {t.requester.email} · {t.at}</span></span>} />
    <div className="grid gap-4 lg:grid-cols-[1fr_300px]">
      <div className="space-y-3">{replies.map((x: any, i: number) => <div key={i} className={cx('rounded-md p-4 border', x.internal ? 'border-accent/40 bg-accent/[.07]' : x.mine ? 'border-brand/30 bg-brand/[.05]' : 'border-line bg-surface')}>
        <div className="text-xs text-muted mb-1">{x.author}{x.internal && ' · internal note'} · {x.at}</div><div className="whitespace-pre-wrap">{x.body}</div></div>)}
        <Card><form onSubmit={(e) => { e.preventDefault(); f.post(r('admin.support.reply', { ticket: t.public_id }), { preserveScroll: true, onSuccess: () => f.reset() }); }} className="space-y-3">
          {Object.keys(macros || {}).length > 0 && <Select value="" onChange={(e: any) => f.setData('body', macros[e.target.value] ?? '')} placeholder="Insert saved reply…" options={Object.keys(macros)} />}
          <Textarea rows={5} value={f.data.body} onChange={(e: any) => f.setData('body', e.target.value)} placeholder="Reply to the user" />
          <div className="flex flex-wrap items-center justify-between gap-3"><Check checked={f.data.internal} onChange={(v: boolean) => f.setData('internal', v)} label="Internal note (user won’t see)" />
            <div className="flex gap-2"><Select value={f.data.status} onChange={(e: any) => f.setData('status', e.target.value)} placeholder="Keep status" options={['awaiting_user', 'resolved', 'closed']} className="h-10 w-auto" /><Button type="submit" loading={f.processing} disabled={!f.data.body}>Send</Button></div></div>
        </form></Card>
      </div>
      <Card className="space-y-4 self-start">
        <Field label="Assigned to"><Select value={t.assigned_to ?? ''} onChange={(e: any) => meta('assigned_to', e.target.value)} placeholder="Unassigned" options={staff.map((s: any) => ({ value: s.id, label: s.name }))} /></Field>
        <Field label="Priority"><Select value={t.priority} onChange={(e: any) => meta('priority', e.target.value)} options={['low', 'normal', 'high', 'urgent']} /></Field>
        <Field label="Status"><Select value={t.status} onChange={(e: any) => meta('status', e.target.value)} options={['open', 'awaiting_user', 'awaiting_admin', 'resolved', 'closed']} /></Field>
        {t.requester.id && <Button size="sm" variant="soft" href={t.requester.type === 'influencer' ? r('admin.creators.show', { influencer: t.requester.id }) : r('admin.brands.show', { user: t.requester.id })}>Open account</Button>}
      </Card>
    </div>
  </>;
}
