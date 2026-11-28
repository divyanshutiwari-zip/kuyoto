import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { StateBadge } from '@/Components/booking';
import { Alert, Avatar, Button, Card, Dropdown, I, MenuLink, PageHeader, Stat, Title } from '@/Components/ui';
import { PlanModal } from '../Creators/Show';
import { confirm } from '@/lib/swal';
import { rupees } from '@/lib/format';
import { r } from '@/lib/route';
import { useAdmin } from '@/Layouts/AdminShell';

export default function BrandShow({ brand: b, bookings, campaigns, wallet, plans }: any) {
  const { can } = useAdmin();
  const [planOpen, setPlanOpen] = useState(false);
  const act = async (a: string, ask?: string, input = false) => { let d: any = {}; if (ask) { const v = await confirm(ask, '', { input: input ? 'text' : undefined, danger: ['suspend', 'ban'].includes(a) }); if (v === false) return; if (input) d.reason = v; }
    router.post(r('admin.brands.act', { user: b.public_id, action: a }), d, { preserveScroll: true }); };
  return <>
    <Title>{b.business_name || b.name}</Title>
    <PageHeader back={r('admin.brands')} title={<span className="flex items-center gap-3"><Avatar src={b.logo} name={b.business_name || b.name} size={48} /><span>{b.business_name || b.name}<span className="block text-sm text-muted font-body font-normal">{b.name} · {b.city}</span></span></span>}
      actions={can('brands.edit') && <Dropdown trigger={<Button size="sm" icon="bolt">Actions</Button>}>
        {b.gstin && <MenuLink icon="file-invoice" onClick={() => act('verify-gst', 'Mark GSTIN as verified?')}>Verify GST</MenuLink>}
        <MenuLink icon="gem" onClick={() => setPlanOpen(true)}>Assign plan</MenuLink>
        <MenuLink icon="user-shield" onClick={() => act('trusted', b.is_trusted ? 'Turn normal safety checks back on?' : 'Mark as trusted? (team/tester — skips fake-booking limits)')}>{b.is_trusted ? 'Remove trusted' : 'Mark trusted (tester)'}</MenuLink>
        <MenuLink icon="right-from-bracket" onClick={() => act('logout', 'Sign out all devices?')}>Sign out everywhere</MenuLink>
        {b.status === 'active' ? <><MenuLink icon="ban" danger onClick={() => act('suspend', 'Suspend?', true)}>Suspend</MenuLink><MenuLink icon="skull" danger onClick={() => act('ban', 'Ban permanently?', true)}>Ban</MenuLink></> : <MenuLink icon="rotate-left" onClick={() => act('activate', 'Re-activate?')}>Re-activate</MenuLink>}
      </Dropdown>} />
    {b.status !== 'active' && <Alert tone="danger" className="mb-4" title={`Account ${b.status}`}>{b.status_reason}</Alert>}
    <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6"><Stat label="Bookings" value={bookings.length} /><Stat label="Wallet" value={rupees(wallet.balance)} /><Stat label="Plan" value={b.plan ?? 'free'} /><Stat label="Last active" value={b.last_active ?? '—'} /></div>
    <div className="grid gap-4 lg:grid-cols-[1fr_1.4fr]">
      <Card><h2 className="font-display font-bold mb-3">Details</h2><dl className="space-y-2 text-sm">{[['Email', b.email, b.email_verified], ['Phone', b.phone, b.phone_verified], ['Type', b.brand_type], ['GSTIN', b.gstin], ['Website', b.website], ['Marketing consent', b.marketing_consent ? 'Yes' : 'No'], ['Joined', b.joined]]
        .map(([k, v, ok]: any) => <div key={k} className="flex justify-between gap-3"><dt className="text-muted">{k}</dt><dd className="text-right truncate">{v || '—'} {ok && <I n="circle-check" className="text-brand text-xs" />}</dd></div>)}</dl>
        {campaigns.length > 0 && <><h3 className="font-semibold mt-6 mb-2">Campaigns</h3>{campaigns.map((c: any) => <div key={c.public_id} className="flex justify-between text-sm py-1"><span>{c.title}</span><span className="text-muted">{c.status} · {c.applications_count}</span></div>)}</>}
        <h3 className="font-semibold mt-6 mb-2">Wallet activity</h3>{wallet.transactions.map((t: any, i: number) => <div key={i} className="flex justify-between text-sm py-1"><span className="capitalize">{t.reason.replace(/_/g, ' ')}</span><span className={t.type === 'credit' ? 'text-success' : ''}>{t.type === 'credit' ? '+' : '−'}{rupees(t.amount)}</span></div>)}</Card>
      <Card pad={false} className="overflow-x-auto"><div className="p-5 pb-2 font-display font-bold">Bookings</div><table className="table-k"><tbody>{bookings.map((x: any) => <tr key={x.id}><td><Link href={r('admin.bookings.show', { booking: x.id })} className="hover:text-brandink">{x.title}</Link><div className="text-xs text-muted">{x.creator}</div></td><td className="text-right tabular-nums">{rupees(x.amount)}</td><td><StateBadge s={x.state} /></td><td className="text-muted">{x.at}</td></tr>)}</tbody></table></Card>
    </div>
    {planOpen && <PlanModal plans={plans} onClose={() => setPlanOpen(false)} onSave={(d: any) => router.post(r('admin.brands.act', { user: b.public_id, action: 'plan' }), d, { preserveScroll: true, onSuccess: () => setPlanOpen(false) })} />}
  </>;
}
