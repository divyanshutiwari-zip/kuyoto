import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Button, Card, Empty, Field, I, Input, Modal, PageHeader, Pagination, Select, Tabs, Textarea, Title } from '@/Components/ui';
import { rupees } from '@/lib/format';
import { r } from '@/lib/route';

export default function Disputes({ items, status }: any) {
  const [open, setOpen] = useState<any>(null);
  return <>
    <Title>Disputes</Title>
    <PageHeader title="Disputes" sub="Money stays frozen until you decide." />
    <Tabs value={status} tabs={['open', 'resolved', 'all'].map((s) => ({ value: s, label: s, href: r('admin.disputes') + '?status=' + s }))} className="mb-4" />
    {items.data.length === 0 ? <Empty icon="gavel" title="No disputes" /> : <div className="space-y-3">{items.data.map((d: any) => <Card key={d.id}>
      <div className="flex flex-wrap justify-between gap-2"><div><Badge tone="danger">{d.reason.replace(/_/g, ' ')}</Badge> <Badge>{d.status}</Badge> <span className="text-xs text-muted ml-1">raised by {d.by} · {d.at}</span></div>
        <Link href={r('admin.bookings.show', { booking: d.booking.id })} className="text-sm text-brandink">{d.booking.title}</Link></div>
      <div className="text-sm text-muted mt-1">{d.booking.brand} <I n="arrows-left-right" className="text-xs mx-1" /> {d.booking.creator} · paid {rupees(d.booking.paid)}</div>
      <p className="mt-3 whitespace-pre-line">{d.description}</p>
      {d.evidence.length > 0 && <ul className="mt-2 text-sm">{d.evidence.map((e: any, i: number) => <li key={i}><span className="text-muted">{e.uploader_type}:</span> {e.url ? <a href={e.url} target="_blank" rel="noopener" className="text-brandink break-all">{e.url}</a> : e.note}</li>)}</ul>}
      {d.resolution && <Alert tone="info" className="mt-3">{d.resolution}{d.refund ? ` · refunded ${rupees(d.refund)}` : ''}</Alert>}
      {['open', 'under_review'].includes(d.status) && <Button size="sm" className="mt-4" onClick={() => setOpen(d)}>Resolve</Button>}
    </Card>)}</div>}
    <Pagination links={items.links} />
    {open && <Resolve d={open} onClose={() => setOpen(null)} />}
  </>;
}

function Resolve({ d, onClose }: any) {
  const [x, setX] = useState({ outcome: 'release_to_creator', refund: '', note: '' });
  return <Modal open onClose={onClose} title="Resolve dispute" footer={<Button disabled={!x.note} onClick={() => router.post(r('admin.disputes.resolve', { dispute: d.id }), x, { preserveScroll: true, onSuccess: onClose })}>Confirm decision</Button>}>
    <div className="space-y-4">
      <Field label="Outcome"><Select value={x.outcome} onChange={(e: any) => setX({ ...x, outcome: e.target.value })} options={{ release_to_creator: 'Pay the creator in full', full_refund: 'Full refund to brand', partial_refund: 'Partial refund (rest to creator)' }} /></Field>
      {x.outcome === 'partial_refund' && <Field label="Refund to brand (₹)" help={`Brand paid ${rupees(d.booking.paid)}`}><Input inputMode="numeric" prefix="₹" value={x.refund} onChange={(e: any) => setX({ ...x, refund: e.target.value.replace(/[^\d.]/g, '') })} /></Field>}
      <Field label="Decision note (both sides see this)"><Textarea rows={4} value={x.note} onChange={(e: any) => setX({ ...x, note: e.target.value })} /></Field>
    </div>
  </Modal>;
}
