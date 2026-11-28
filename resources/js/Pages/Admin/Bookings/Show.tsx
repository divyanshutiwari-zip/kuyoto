import { Link, router } from '@inertiajs/react';
import { Deliverables, StateBadge, Timeline } from '@/Components/booking';
import { Badge, Button, Card, I, PageHeader, Title } from '@/Components/ui';
import { confirm } from '@/lib/swal';
import { cx, rupees } from '@/lib/format';
import { r } from '@/lib/route';
import { useAdmin } from '@/Layouts/AdminShell';

export default function BookingShow({ booking: b, financials: f, events, deliverables, disputes, messages }: any) {
  const { can } = useAdmin();
  const act = async (a: string, title: string, input = true, amount = false) => {
    const v = await confirm(title, amount ? 'Amount in ₹ (empty = full)' : '', { input: input ? 'text' : undefined, placeholder: amount ? 'e.g. 500' : 'Reason / note', danger: a !== 'note' });
    if (v === false) return;
    router.post(r('admin.bookings.act', { booking: b.public_id, action: a }), amount ? { amount: v || null, reason: 'Admin refund' } : { reason: v }, { preserveScroll: true });
  };
  const lines = f ? [['Creator rate', f.influencer_rate], ['Brand markup', f.brand_markup], ['Extras', f.extras_amount], ['Platform fee', f.platform_fee], ['GST on fees', f.gst_on_fees], ['Coupon', -f.coupon_discount], ['Brand paid', f.brand_pays_total, true],
    ['Creator commission', -f.influencer_commission], ['Creator payout', f.influencer_net_payout, true], ['Platform revenue', f.platform_revenue, true]] : [];
  return <>
    <Title>{b.title}</Title>
    <PageHeader back={r('admin.bookings')} title={b.title} sub={<span className="flex items-center gap-2"><StateBadge s={b.state} /><code className="text-xs">{b.public_id}</code>{b.offline && <Badge tone="accent">offline</Badge>}</span>}
      actions={can('bookings.edit') && <><Button size="sm" variant="ghost" icon="note-sticky" onClick={() => act('note', 'Add internal note')}>Note</Button>
        <Button size="sm" variant="ghost" icon="ban" onClick={() => act('cancel', 'Cancel booking?')}>Cancel</Button>
        <Button size="sm" variant="soft" icon="rotate-left" onClick={() => act('refund', 'Refund brand', true, true)}>Refund</Button>
        {['delivered', 'approved'].includes(b.state) && <Button size="sm" icon="money-bill-transfer" onClick={() => act('release', 'Approve & release payout to creator?', false)}>Release</Button>}</>} />
    <div className="grid gap-4 lg:grid-cols-[1fr_360px]">
      <div className="space-y-4 min-w-0">
        <Card><div className="grid sm:grid-cols-2 gap-4 text-sm"><div><div className="text-muted">Brand</div><Link href={r('admin.brands.show', { user: b.brand.id })} className="font-medium hover:text-brandink">{b.brand.name}</Link></div>
          <div><div className="text-muted">Creator</div><Link href={r('admin.creators.show', { influencer: b.creator.id })} className="font-medium hover:text-brandink">{b.creator.name}</Link></div>
          <div><div className="text-muted">Due</div>{b.due ?? '—'}</div><div><div className="text-muted">Paid at</div>{b.paid_at ?? '—'}</div></div>
          <p className="mt-4 whitespace-pre-line">{b.brief}</p>{b.cancel_reason && <p className="mt-3 text-sm text-danger">Cancelled: {b.cancel_reason}</p>}</Card>
        {disputes.length > 0 && <Card className="border-danger/40"><h2 className="font-display font-bold mb-3">Disputes</h2>{disputes.map((d: any) => <div key={d.public_id} className="mb-3"><Badge tone="danger">{d.status}</Badge> <b className="ml-1">{d.reason}</b> <span className="text-xs text-muted">by {d.raised_by_type}</span><p className="text-sm mt-1">{d.description}</p>
          {d.evidence.map((e: any, i: number) => <a key={i} href={e.url} target="_blank" rel="noopener" className="block text-sm text-brandink break-all">{e.uploader_type}: {e.url || e.note}</a>)}{d.resolution_note && <p className="text-sm text-muted mt-1">Resolution: {d.resolution_note}</p>}</div>)}
          <Button size="sm" href={r('admin.disputes')}>Resolve in disputes</Button></Card>}
        <Card><h2 className="font-display font-bold mb-3">Deliveries</h2><Deliverables items={deliverables.map((d: any, i: number) => ({ ...d, id: i }))} /></Card>
        <Card><h2 className="font-display font-bold mb-3">Chat (last 50)</h2><div className="space-y-2 max-h-96 overflow-y-auto">{messages.map((m: any, i: number) => <div key={i} className={cx('text-sm rounded-sm px-3 py-2', m.sender_type === 'brand' ? 'bg-surface2' : 'bg-brand/10', m.is_flagged && 'ring-1 ring-danger')}><b className="capitalize">{m.sender_type}:</b> {m.body}</div>)}{messages.length === 0 && <p className="text-sm text-muted">No messages.</p>}</div></Card>
      </div>
      <aside className="space-y-4">
        <Card><h2 className="font-display font-bold mb-3">Money (frozen at payment)</h2>{f ? <dl className="space-y-1.5 text-sm">{lines.map(([k, v, strong]: any) => <div key={k} className={cx('flex justify-between', strong && 'font-semibold border-t border-line pt-1.5')}><dt className={strong ? '' : 'text-muted'}>{k}</dt><dd className="tabular-nums">{v < 0 ? '−' + rupees(-v) : rupees(v)}</dd></div>)}</dl> : <p className="text-sm text-muted">Not paid yet. Quoted {rupees(b.quoted_rate)}.</p>}</Card>
        <Card><h2 className="font-display font-bold mb-3">Timeline</h2><Timeline items={events} /></Card>
      </aside>
    </div>
  </>;
}
