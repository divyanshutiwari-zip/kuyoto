import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import QRCode from 'qrcode';
import { Badge, Button, Card, Empty, I, Modal, PageHeader, Title } from '@/Components/ui';
import { api } from '@/lib/http';
import { pay } from '@/lib/checkout';
import { rupees } from '@/lib/format';
import { toast } from '@/lib/swal';
import { useT } from '@/lib/i18n';

export function EventCard({ e, onClick, href }: any) {
  const t = useT();
  const body = <><div className="aspect-[16/9] bg-surface2 overflow-hidden">{e.cover ? <img src={e.cover} alt="" loading="lazy" className="size-full object-cover" /> : <div className="size-full grid place-items-center text-4xl text-muted"><I n="ticket" /></div>}</div>
    <div className="p-4"><div className="text-xs font-medium text-brandink">{e.starts}</div><h3 className="font-display text-lg font-bold mt-1 leading-snug">{e.title}</h3>
      <div className="text-sm text-muted mt-1 truncate"><I n="location-dot" /> {[e.venue, e.city].filter(Boolean).join(', ') || '—'}</div>
      <div className="mt-3 flex items-center justify-between"><b className="font-display">{e.price > 0 ? rupees(e.price) : t('events.free', 'Free')}</b>{e.left !== null && <Badge tone={e.left > 0 ? 'muted' : 'danger'}>{e.left > 0 ? t('events.left', ':n seats left', { n: e.left }) : t('events.full', 'Full')}</Badge>}</div></div></>;
  return href ? <a href={href} className="card overflow-hidden block hover:border-brand transition">{body}</a> : <button onClick={onClick} className="card overflow-hidden text-left w-full hover:border-brand transition">{body}</button>;
}

export default function Events({ area, events, tickets, open, wallet }: any) {
  const t = useT();
  const base = area === 'creator' ? '/creator' : '/app';
  const [ev, setEv] = useState<any>(open);
  const [qty, setQty] = useState(1);
  const [busy, setBusy] = useState(false);
  const [ticket, setTicket] = useState<any>(null);
  const [qr, setQr] = useState('');
  useEffect(() => { if (ticket) QRCode.toDataURL(ticket.code, { width: 260, margin: 1 }).then(setQr); }, [ticket]);
  const buy = async (useWallet = false) => {
    setBusy(true);
    try {
      const res: any = await api(`${base}/events/${ev.slug}/tickets`, { method: 'POST', body: { qty, wallet: useWallet } });
      if (res.paid) { toast(res.message, 'success'); setEv(null); router.reload(); } else if (res.payment) await pay(res, { onDone: () => { setEv(null); router.reload(); } }); else toast(res.message || t('events.failed', 'Could not book.'), 'error');
    } catch (e: any) { toast(e?.message || t('events.failed', 'Could not book.'), 'error'); }
    setBusy(false);
  };
  return <>
    <Title>{t('nav.events', 'Events')}</Title>
    <PageHeader title={t('nav.events', 'Events')} sub={t('events.sub', 'Meetups and workshops for the Kuyoto community.')} />
    {tickets.length > 0 && <section className="mb-6"><h2 className="font-display font-bold mb-3">{t('events.mine', 'My tickets')}</h2><div className="scroll-x gap-3 -mx-4 px-4 sm:mx-0 sm:px-0">{tickets.map((x: any) => <button key={x.code} onClick={() => setTicket(x)} className="snap-start shrink-0 w-64 ticket-card card p-4 text-left">
      <div className="text-xs text-brandink">{x.event.starts}</div><div className="font-semibold mt-1 truncate">{x.event.title}</div><div className="mt-3 flex items-center justify-between text-sm"><span>{x.qty} × <I n="ticket" /></span><Badge tone={x.status === 'checked_in' ? 'muted' : 'brand'}>{x.status === 'checked_in' ? t('events.used', 'Used') : t('events.show_qr', 'Show QR')}</Badge></div></button>)}</div></section>}
    {events.length === 0 ? <Empty icon="ticket" title={t('events.none', 'No upcoming events')} text={t('events.none_text', 'New meetups are announced here.')} />
      : <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">{events.map((e: any) => <EventCard key={e.slug} e={e} onClick={() => { setEv(e); setQty(1); }} />)}</div>}
    {ev && <Modal open onClose={() => setEv(null)} title={ev.title} footer={ev.left === 0 ? undefined : <>{wallet !== null && ev.price > 0 && wallet >= ev.price * qty && <Button variant="soft" loading={busy} onClick={() => buy(true)}>{t('events.wallet', 'Pay from wallet')}</Button>}
      <Button loading={busy} onClick={() => buy(false)}>{ev.price > 0 ? t('events.pay', 'Pay :a', { a: rupees(ev.price * qty) }) : t('events.book', 'Book free seat')}</Button></>}>
      <div className="text-sm text-brandink font-medium">{ev.starts}</div><div className="text-sm text-muted mt-1"><I n="location-dot" /> {[ev.venue, ev.city].filter(Boolean).join(', ')}</div>
      {ev.description && <p className="mt-4 whitespace-pre-line text-[15px]">{ev.description}</p>}
      {ev.left !== 0 && <div className="mt-5 flex items-center gap-3"><span className="text-sm">{t('events.qty', 'Tickets')}</span><div className="flex items-center gap-2"><button className="btn-icon border border-line" onClick={() => setQty(Math.max(1, qty - 1))} aria-label="Less"><I n="minus" /></button><b className="w-6 text-center tabular-nums">{qty}</b><button className="btn-icon border border-line" onClick={() => setQty(Math.min(ev.left ?? 10, 10, qty + 1))} aria-label="More"><I n="plus" /></button></div></div>}
    </Modal>}
    {ticket && <Modal open onClose={() => { setTicket(null); setQr(''); }} title={ticket.event.title}><div className="text-center">{qr && <img src={qr} alt="Ticket QR" className="mx-auto rounded-md bg-white p-2" width={220} height={220} />}
      <div className="font-mono text-sm mt-3 break-all">{ticket.code}</div><div className="text-sm text-muted mt-1">{ticket.qty} {t('events.tickets_l', 'ticket(s)')} · {ticket.event.starts}</div><p className="text-xs text-muted mt-3">{t('events.qr_help', 'Show this at the entry.')}</p></div></Modal>}
  </>;
}
