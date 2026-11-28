import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Button, Card, Empty, Field, I, Input, PageHeader, Pagination, Stat, Title } from '@/Components/ui';
import { useAdmin } from '@/Layouts/AdminShell';
import { r } from '@/lib/route';

/** Every email the site sent (recipient + subject), a test-send, and shortcuts to the templates and SMTP keys. */
export default function Emails({ logs, stats, mailer, q }: any) {
  const { can } = useAdmin();
  const [s, setS] = useState(q ?? '');
  const f = useForm({ to: '' });
  return <>
    <Title>Emails</Title>
    <PageHeader title="Emails" sub="What Kuyoto sent, to whom and when. Edit the wording in Notification templates."
      actions={<>{can('templates.edit') && <Button variant="soft" icon="pen" href={r('admin.r.index', { resource: 'notification-template' })}>Edit templates</Button>}
        {can('settings.edit') && <Button variant="ghost" icon="plug" href={r('admin.integrations')}>SMTP settings</Button>}</>} />
    {!mailer.real && <Alert tone="warning" className="mb-5" title={`Emails are not really sent (mailer: ${mailer.driver})`}>Add SMTP (Gmail, Zoho, Brevo, Amazon SES…) in Integrations & API keys, then send a test below.</Alert>}
    <div className="grid gap-3 grid-cols-3 mb-5"><Stat label="Today" value={stats.today} icon="paper-plane" /><Stat label="Last 7 days" value={stats.week} icon="calendar-week" /><Stat label="All time" value={stats.total} icon="envelope" /></div>
    <div className="grid gap-5 lg:grid-cols-[1fr_320px]">
      <div className="min-w-0">
        <form onSubmit={(e) => { e.preventDefault(); router.get(r('admin.emails'), s ? { q: s } : {}, { preserveState: true }); }} className="relative mb-3"><I n="magnifying-glass" className="absolute left-3.5 top-1/2 -translate-y-1/2 text-muted text-sm" /><Input value={s} onChange={(e: any) => setS(e.target.value)} placeholder="Search email or subject" className="pl-9" /></form>
        {logs.data.length === 0 ? <Empty icon="envelope-open" title="No emails yet" text="Signups, bookings and payouts send emails — they’ll be listed here." />
          : <Card pad={false} className="overflow-x-auto"><table className="table-k"><thead><tr><th>To</th><th>Subject</th><th>Sent</th><th /></tr></thead>
            <tbody>{logs.data.map((e: any) => <tr key={e.id}><td className="whitespace-nowrap">{e.to}</td><td className="max-w-[360px] truncate">{e.subject}</td><td className="text-muted whitespace-nowrap">{e.at}</td><td><Badge tone={e.status === 'sent' ? 'brand' : 'danger'}>{e.status}</Badge></td></tr>)}</tbody></table></Card>}
        <Pagination links={logs.links} />
      </div>
      <aside className="space-y-4">
        <Card><h2 className="font-display font-bold">Send a test</h2><p className="text-sm text-muted mt-0.5 mb-3">From <b>{mailer.from || '—'}</b> via <b>{mailer.driver}</b>.</p>
          {can('emails.send') ? <form onSubmit={(e) => { e.preventDefault(); f.post(r('admin.emails.test'), { preserveScroll: true }); }} className="space-y-3">
            <Field error={f.errors.to}><Input type="email" value={f.data.to} onChange={(e: any) => f.setData('to', e.target.value)} placeholder="you@example.com" required /></Field>
            <Button type="submit" className="w-full" icon="paper-plane" loading={f.processing}>Send test email</Button></form> : <p className="text-sm text-muted">You need the “Send test / broadcast emails” permission.</p>}
        </Card>
        <Card className="text-sm"><h3 className="font-semibold mb-2">Good to know</h3><ul className="space-y-1.5 text-muted"><li>• Only the address and subject are kept — never the message body.</li><li>• Emails that fail show up as “Failed background jobs” in Site Doctor.</li><li>• Which events send email (and in which language) is set per template.</li></ul></Card>
      </aside>
    </div>
  </>;
}
