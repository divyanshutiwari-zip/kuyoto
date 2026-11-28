import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Button, Card, Empty, I, Input, PageHeader, Title } from '@/Components/ui';
import { r } from '@/lib/route';

const LABEL: Record<string, string> = { sqli: 'SQL injection', xss: 'Script injection (XSS)', traversal: 'Path traversal', probe: 'Probe (.env/.git/wp-admin)', scanner: 'Hacking tool', flood: 'Flood',
  ip_banned: 'IP banned', booking_held: 'Booking held', booking_blocked: 'Booking refused', self_booking: 'Self-booking', captcha_fail: 'Bot check failed', signup_farm: 'Account farming', 'trust.photo_rejected': 'Photo rejected' };

/** Attacks blocked, IP bans, and booking requests waiting for a safety check. */
export default function Security({ events, counts, banned, held, type }: any) {
  const [ip, setIp] = useState('');
  return <>
    <Title>Security</Title>
    <PageHeader title="Security shield" sub="Firewall, IP bans and the fake-booking check. Tune limits in Settings → Security & limits." actions={<Button size="sm" variant="ghost" href={r('admin.settings', { group: 'security' })} icon="sliders">Security settings</Button>} />
    <div className="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-2 mb-6">{Object.keys(LABEL).filter((k) => counts[k]).map((k) =>
      <button key={k} onClick={() => router.get(r('admin.security'), { type: type === k ? '' : k })} className={`card p-3 text-left ${type === k ? 'border-brand' : ''}`}><div className="font-display text-2xl font-bold">{counts[k]}</div><div className="text-xs text-muted">{LABEL[k]} · 24h</div></button>)}
      {Object.keys(counts).length === 0 && <Card className="col-span-full p-4 text-sm text-muted"><I n="circle-check" className="text-brand" /> Nothing blocked in the last 24 hours.</Card>}
    </div>

    <Card className="mb-6"><h2 className="font-display font-bold mb-1">Booking requests waiting for review <Badge tone={held.length ? 'accent' : 'muted'}>{held.length}</Badge></h2>
      <p className="text-sm text-muted mb-3">The creator hasn’t seen these yet. Release real ones; turn down fakes.</p>
      {held.length === 0 ? <Empty icon="shield-halved" title="All clear" text="No requests are on hold." /> : <div className="space-y-3">{held.map((b: any) => <div key={b.id} className="rounded-md border border-line p-3">
        <div className="flex flex-wrap items-center justify-between gap-2"><div className="font-semibold">{b.brand.name} → {b.creator} <span className="text-muted font-normal">· {b.title} · {b.at}</span></div><Badge tone={b.score >= 70 ? 'danger' : 'accent'}>Risk {b.score}</Badge></div>
        <div className="text-xs text-muted mt-1">{b.brand.email} · {b.brand.phone ?? 'no phone'} {b.brand.phone_ok ? '(verified)' : '(unverified)'} · joined {b.brand.joined}</div>
        <div className="flex flex-wrap gap-1 mt-2">{b.reasons.map((x: string) => <Badge key={x}>{x.replace(/_/g, ' ')}</Badge>)}</div>
        <p className="text-sm mt-2 whitespace-pre-line">{b.brief}</p>
        <div className="flex gap-2 mt-3"><Button size="sm" icon="check" onClick={() => router.post(r('admin.security.review', { booking: b.id }), { approve: true }, { preserveScroll: true })}>Release to creator</Button>
          <Button size="sm" variant="ghost" icon="xmark" onClick={() => router.post(r('admin.security.review', { booking: b.id }), { approve: false }, { preserveScroll: true })}>Turn down</Button></div>
      </div>)}</div>}
    </Card>

    <Card className="mb-6"><h2 className="font-display font-bold mb-3">Banned IPs</h2>
      {Object.keys(banned).length === 0 ? <p className="text-sm text-muted">No IP is banned right now.</p> : <table className="table-k"><tbody>{Object.entries(banned).map(([k, v]: any) => <tr key={k}><td className="font-mono text-xs">{k}</td><td className="text-xs">{LABEL[v.reason] ?? v.reason}</td><td className="text-xs text-muted">until {v.until}</td>
        <td className="text-right"><Button size="sm" variant="ghost" onClick={() => router.post(r('admin.security.ban'), { ip: k, unban: true }, { preserveScroll: true })}>Unban</Button></td></tr>)}</tbody></table>}
      <form className="flex gap-2 mt-3" onSubmit={(e) => { e.preventDefault(); router.post(r('admin.security.ban'), { ip, minutes: 1440 }, { preserveScroll: true, onSuccess: () => setIp('') }); }}>
        <Input value={ip} onChange={(e: any) => setIp(e.target.value)} placeholder="IP address" className="w-56 h-9" /><Button size="sm" type="submit" variant="outline" disabled={!ip} icon="ban">Ban for 24 h</Button></form>
    </Card>

    <Card style={{ padding: 0 }}><div className="p-4 pb-2 font-display font-bold">Latest events {type && <Badge>{LABEL[type] ?? type}</Badge>}</div>
      <div className="overflow-x-auto"><table className="table-k"><thead><tr><th>When</th><th>Type</th><th>IP</th><th>Where / who</th></tr></thead><tbody>{events.map((e: any) => <tr key={e.id}>
        <td className="text-xs whitespace-nowrap">{e.at}</td><td><Badge tone={['sqli', 'xss', 'scanner', 'traversal'].includes(e.type) ? 'danger' : 'muted'}>{LABEL[e.type] ?? e.type}</Badge></td>
        <td className="font-mono text-xs">{e.ip}</td><td className="text-xs break-all max-w-[420px]">{e.path}{e.who && <span className="text-muted"> · {e.who}</span>}</td></tr>)}</tbody></table></div></Card>
  </>;
}
