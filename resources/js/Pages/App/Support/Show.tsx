import { useForm } from '@inertiajs/react';
import { Badge, Button, Card, Check, PageHeader, Textarea, Title } from '@/Components/ui';
import { cx, stateTone } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function SupportShow({ ticket, replies, area }: any) {
  const t = useT();
  const base = area === 'creator' ? '/creator' : '/app';
  const f = useForm({ body: '', close: false });
  return <>
    <Title>{ticket.subject}</Title>
    <PageHeader back={`${base}/support`} title={ticket.subject} sub={<Badge tone={stateTone(ticket.status)}>{ticket.status.replace('_', ' ')}</Badge>} />
    <div className="max-w-3xl space-y-3">{replies.map((r: any, i: number) => <div key={i} className={cx('rounded-lg p-4', r.team ? 'bg-brand/[.07] border border-brand/30' : 'card')}>
      <div className="text-xs text-muted mb-1.5">{r.team ? t('support.team', 'Kuyoto support') : t('support.you', 'You')} · {r.at}</div><div className="whitespace-pre-wrap">{r.body}</div></div>)}</div>
    {!['closed'].includes(ticket.status) && <Card className="max-w-3xl mt-6">
      <form onSubmit={(e) => { e.preventDefault(); f.post(`${base}/support/${ticket.id}`, { preserveScroll: true, onSuccess: () => f.reset() }); }} className="space-y-3">
        <Textarea rows={4} value={f.data.body} onChange={(e: any) => f.setData('body', e.target.value)} placeholder={t('support.reply_ph', 'Write a reply')} required />
        <div className="flex items-center justify-between"><Check checked={f.data.close} onChange={(v: boolean) => f.setData('close', v)} label={t('support.solved', 'My issue is solved')} /><Button type="submit" loading={f.processing}>{t('support.reply', 'Reply')}</Button></div>
      </form></Card>}
  </>;
}
