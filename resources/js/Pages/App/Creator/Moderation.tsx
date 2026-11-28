import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Button, Card, Check, Empty, I, Modal, PageHeader, Textarea, Title } from '@/Components/ui';
import { cx } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function Moderation({ status, strikes, ladder, policy, canEmail }: any) {
  const t = useT();
  const [appeal, setAppeal] = useState<any>(null);
  const active = strikes.filter((s: any) => s.active).length;
  const steps = [[ladder.warn, t('mod.warn', 'Warning'), 'triangle-exclamation', 'accent'], [ladder.hide, t('mod.hide', 'Hidden from search for :d days', { d: ladder.hide_days }), 'eye-slash', 'pop'], [ladder.suspend, t('mod.suspend', 'Account suspended'), 'ban', 'danger']];
  return <>
    <Title>{t('nav.moderation', 'Account health')}</Title>
    <PageHeader title={t('nav.moderation', 'Account health')} sub={t('mod.sub', 'Keep deals on Kuyoto so both sides stay protected. Sharing phone numbers, emails or handles leads to strikes.')} />
    {status.account === 'suspended' ? <Alert tone="danger" className="mb-6" title={t('mod.suspended', 'Your account is suspended')}>{status.reason} — {t('mod.appeal_hint', 'you can appeal below.')}</Alert>
      : status.hidden_until ? <Alert tone="warning" className="mb-6" title={t('mod.hidden_until', 'Hidden from search until :d', { d: status.hidden_until })}>{status.reason}</Alert>
        : <Alert tone="brand" className="mb-6" title={active ? t('mod.ok_strikes', 'Your account is active') : t('mod.ok', 'All good — no active strikes')} />}
    <div className="grid gap-6 lg:grid-cols-[1fr_340px]">
      <div>
        <h2 className="font-display text-lg font-bold mb-3">{t('mod.history', 'Strikes')}</h2>
        {strikes.length === 0 ? <Empty icon="heart-pulse" title={t('mod.none', 'Clean record')} text={t('mod.none_text', 'Thanks for keeping Kuyoto safe.')} />
          : <div className="space-y-3">{strikes.map((s: any) => <Card key={s.id} className={cx(!s.active && 'opacity-60')}>
            <div className="flex flex-wrap items-center justify-between gap-2"><span className="font-semibold">{s.reason}</span><span className="flex gap-2"><Badge tone={s.active ? 'danger' : 'muted'}>{s.active ? t('mod.active', 'Active') : t('mod.expired', 'Expired')}</Badge><Badge>{s.action}</Badge></span></div>
            <div className="text-sm text-muted mt-1">{t('mod.where', 'Found in')} {s.source} · {s.at}{s.expires && ` · ${t('mod.expires', 'expires :d', { d: s.expires })}`}</div>
            {s.appeal ? <Alert tone={s.appeal.status === 'accepted' ? 'brand' : s.appeal.status === 'rejected' ? 'danger' : 'info'} className="mt-3" title={t('mod.appeal_status', 'Appeal :s', { s: s.appeal.status })}>{s.appeal.admin_note}</Alert>
              : s.active && <Button size="sm" variant="soft" className="mt-3" onClick={() => setAppeal(s)}>{t('mod.appeal', 'Appeal this')}</Button>}
          </Card>)}</div>}
      </div>
      <aside className="space-y-4">
        <Card><h2 className="font-semibold mb-3">{t('mod.ladder', 'How strikes work')}</h2>
          <ol className="space-y-3">{steps.map(([n, l, ic, tone]: any, i) => <li key={i} className="flex items-center gap-3"><span className={`size-9 grid place-items-center rounded-full bg-${tone}/15 text-${tone}`}><I n={ic} /></span><div className="text-sm"><b>{t('mod.strike_n', 'Strike :n', { n })}</b><div className="text-muted">{l}</div></div></li>)}</ol>
          <p className="text-xs text-muted mt-4">{t('mod.expiry', 'Strikes expire after :d days.', { d: ladder.expiry })}</p></Card>
        {policy && <Card><h2 className="font-semibold mb-2">{t('mod.policy', 'Community rules')}</h2><div className="text-sm text-muted whitespace-pre-line">{policy}</div></Card>}
      </aside>
    </div>
    {appeal && <AppealModal s={appeal} canEmail={canEmail} onClose={() => setAppeal(null)} />}
  </>;
}

function AppealModal({ s, canEmail, onClose }: any) {
  const t = useT();
  const f = useForm({ message: '', email_admin: false });
  return <Modal open onClose={onClose} title={t('mod.appeal', 'Appeal this strike')} footer={<Button loading={f.processing} disabled={f.data.message.length < 20} onClick={() => f.post(`/creator/moderation/${s.id}/appeal`, { preserveScroll: true, onSuccess: onClose })}>{t('mod.send', 'Send appeal')}</Button>}>
    <p className="text-sm text-muted mb-3">{t('mod.appeal_text', 'Explain what happened. A person on our team reads every appeal, usually within 48 hours.')}</p>
    <Textarea rows={6} value={f.data.message} onChange={(e: any) => f.setData('message', e.target.value)} />
    {f.errors.message && <p className="field-error">{f.errors.message}</p>}
    {canEmail && <Check className="mt-3" checked={f.data.email_admin} onChange={(v: boolean) => f.setData('email_admin', v)} label={t('mod.email', 'Also email the team')} />}
  </Modal>;
}
