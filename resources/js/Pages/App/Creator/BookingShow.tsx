import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import BookingExtrasPanel from '@/Components/BookingExtrasPanel';
import { Deliverables, StateBadge, Timeline, VenueCard } from '@/Components/booking';
import { ListGroup, ListRow, StatusHero, StickyAction } from '@/Components/app';
import { BookingJourney, creatorStatus, isDone } from '@/Components/bookingFlow';
import { Alert, Avatar, Button, Card, Field, I, Input, Modal, PageHeader, Textarea, Title } from '@/Components/ui';
import { DisputeModal, ReviewModal } from '@/Components/booking';
import { deliverableLabel, rupees } from '@/lib/format';
import { confirm } from '@/lib/swal';
import { useT } from '@/lib/i18n';

export default function CreatorBookingShow({ booking: b, money, timeline, deliverables, actions, extras }: any) {
  const t = useT();
  const url = `/creator/bookings/${b.id}`;
  const [counter, setCounter] = useState(false);
  const [deliver, setDeliver] = useState(false);
  const [review, setReview] = useState(false);
  const [dispute, setDispute] = useState(false);
  const act = (a: string, data: any = {}) => router.post(`${url}/${a}`, data, { preserveScroll: true, forceFormData: !!data.file });
  const can = (a: string) => actions.includes(a);
  const st = creatorStatus(b, money, t);
  const decline = async () => { const r = await confirm(t('cb.reject_q', 'Decline this request?'), '', { input: 'text', placeholder: t('cb.reject_ph', 'Optional reason'), danger: true }); if (r !== false) act('reject', { reason: r }); };
  const primary = can('accept') ? <>{can('counter') && <Button variant="outline" className="flex-1" onClick={() => setCounter(true)}>{t('cb.other_price', 'Other price')}</Button>}<Button className="flex-1" icon="check" onClick={() => act('accept')}>{t('cb.accept_short', 'Accept')}</Button></>
    : b.state === 'paid' ? <Button className="flex-1" icon="play" onClick={() => act('start')}>{t('cb.start', 'Start work')}</Button>
    : can('deliver') ? <Button className="flex-1" icon="paper-plane" onClick={() => setDeliver(true)}>{t('cb.deliver', 'Deliver work')}</Button>
    : can('review') ? <Button className="flex-1" icon="star" onClick={() => setReview(true)}>{t('cb.rate_brand', 'Rate the brand')}</Button>
    : isDone(b.state) ? <Button className="flex-1" href="/creator/earnings" icon="wallet">{t('cb.see_earnings', 'See earnings')}</Button> : null;

  return <div className="max-w-5xl mx-auto">
    <Title>{b.title}</Title>
    <PageHeader back="/creator/bookings" title={b.title} sub={<span className="flex items-center gap-2"><StateBadge s={b.state} /><span className="text-sm">#{b.id.slice(-8)}</span></span>}
      actions={b.conversation && <Button href={`/creator/chat/${b.conversation}`} variant="outline" icon="comments">{t('bk.chat', 'Chat')}</Button>} />
    <div className="grid gap-5 lg:grid-cols-[1fr_340px]">
      <div className="space-y-5 min-w-0">
        <StatusHero tone={st.tone} icon={st.icon} title={st.title} text={st.text}>{primary && <div className="hidden lg:flex gap-2">{primary}{can('reject') && <Button variant="ghost" onClick={decline}>{t('cb.reject', 'Decline')}</Button>}</div>}</StatusHero>
        <div className="card p-4 sm:p-5"><BookingJourney state={b.state} t={t} /></div>
        <BookingExtrasPanel x={extras} viewer="creator" />
        {b.state === 'revision_requested' && deliverables[0]?.feedback && <Alert tone="pop" title={t('cb.revision', 'Changes requested')}>{deliverables[0]?.feedback}</Alert>}
        <ListGroup title={t('bk.details', 'Booking details')}>
          <ListRow img={<Avatar src={b.brand.logo} name={b.brand.name} size={40} />} label={b.brand.name} sub={<span className="capitalize">{(b.brand.type || '').replace('_', ' ')}</span>} />
          <div className="px-4 py-3.5"><div className="text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">{t('bk.brief', 'Brief')}</div><p className="whitespace-pre-line leading-relaxed text-[15px]">{b.brief}</p>
            {b.deliverables?.length > 0 && <div className="mt-3 flex flex-wrap gap-2">{b.deliverables.map((d: any, i: number) => <span key={i} className="chip">{d.qty ?? 1} × {deliverableLabel(d.type)}</span>)}</div>}</div>
          <ListRow icon="calendar" label={t('bk.due', 'Due')} right={b.due ?? t('wz.any_day', 'Any day')} chevron={false} />
          <ListRow icon="copyright" label={t('bk.usage', 'Usage rights')} right={`${b.usage_days} ${t('common.days', 'days')}`} chevron={false} />
          {b.draft_required && <ListRow icon="eye" tone="accent" label={t('cb.draft_first', 'Send a draft before posting')} chevron={false} />}
        </ListGroup>
        <VenueCard v={b.venue} />
        <Card><h2 className="font-display text-lg font-bold mb-4">{t('bk.deliveries', 'Deliveries')}</h2><Deliverables items={deliverables} /></Card>
        <details className="card group"><summary className="flex items-center justify-between cursor-pointer list-none p-4 sm:p-5 font-display text-lg font-bold">{t('bk.history', 'History')}<I n="chevron-down" className="text-sm text-muted group-open:rotate-180 transition" /></summary><div className="px-4 sm:px-5 pb-5"><Timeline items={timeline} /></div></details>
      </div>
      <aside className="space-y-4 lg:sticky lg:top-24 self-start">
        <Card><h2 className="font-semibold mb-3">{t('cb.your_earning', 'Your earning')}</h2>
          <dl className="space-y-2 text-sm"><div className="flex justify-between"><dt className="text-muted">{t('rates.your_rate_s', 'Your rate')}</dt><dd>{rupees(money.rate)}</dd></div>
            {money.show_commission_line !== false && <div className="flex justify-between"><dt className="text-muted">{t('cb.commission', 'Platform commission')}{money.commission_percent && ` (${money.commission_percent}%)`}</dt><dd>−{rupees(money.commission)}</dd></div>}
            <div className="flex justify-between pt-2 border-t border-line font-semibold"><dt>{t('cb.you_get', 'You get')}</dt><dd className="font-display text-xl text-brandink">{rupees(money.net)}</dd></div></dl>
          {!money.final && <p className="text-xs text-muted mt-2">{t('cb.estimate', 'Estimate — final after the brand pays.')}</p>}</Card>
        {(can('reject') || can('cancel') || can('dispute')) && <ListGroup title={t('bk.more', 'More options')}>
          {can('reject') && <ListRow onClick={decline} icon="xmark" label={t('cb.reject', 'Decline')} danger />}
          {can('cancel') && !can('accept') && <ListRow onClick={async () => { const r = await confirm(t('bk.cancel_q', 'Cancel this booking?'), t('cb.cancel_warn', 'Cancelling after payment refunds the brand fully and may affect your trust score.'), { input: 'textarea', danger: true }); if (r) act('cancel', { reason: r }); }} icon="ban" label={t('bk.cancel', 'Cancel booking')} danger />}
          {can('dispute') && <ListRow onClick={() => setDispute(true)} icon="triangle-exclamation" label={t('bk.dispute', 'Report a problem')} danger />}
        </ListGroup>}
      </aside>
    </div>
    {primary && <StickyAction desktop={false}>{primary}</StickyAction>}
    {counter && <CounterModal onClose={() => setCounter(false)} onSubmit={(d: any) => act('counter', d)} current={b.quoted_rate} />}
    {deliver && <DeliverModal onClose={() => setDeliver(false)} onSubmit={(d: any) => act('deliver', d)} />}
    {review && <ReviewModal onClose={() => setReview(false)} onSubmit={(d: any) => act('review', d)} />}
    {dispute && <DisputeModal onClose={() => setDispute(false)} onSubmit={(d: any) => act('dispute', d)} reasons={['not_paid', 'scope_change', 'abusive', 'fraud', 'other']} />}
  </div>;
}

function CounterModal({ onClose, onSubmit, current }: any) {
  const t = useT();
  const [rate, setRate] = useState(String(Math.round(current / 100)));
  const [note, setNote] = useState('');
  return <Modal open onClose={onClose} title={t('cb.counter', 'Suggest a different price')} footer={<Button onClick={() => { onSubmit({ rate, note }); onClose(); }} disabled={!rate}>{t('cb.send_offer', 'Send offer')}</Button>}>
    <Field label={t('rates.your_rate_s', 'Your rate')}><Input inputMode="numeric" prefix="₹" value={rate} onChange={(e: any) => setRate(e.target.value.replace(/\D/g, ''))} /></Field>
    <Field label={t('cb.why', 'Why? (helps the brand say yes)')} optional className="mt-3"><Textarea rows={3} value={note} onChange={(e: any) => setNote(e.target.value)} /></Field>
  </Modal>;
}

function DeliverModal({ onClose, onSubmit }: any) {
  const t = useT();
  const [d, setD] = useState<any>({ url: '', note: '', file: null });
  return <Modal open onClose={onClose} title={t('cb.deliver', 'Deliver work')} footer={<Button onClick={() => { onSubmit(Object.fromEntries(Object.entries(d).filter(([, v]) => v))); onClose(); }} disabled={!d.url && !d.file}>{t('cb.submit', 'Submit delivery')}</Button>}>
    <div className="space-y-4">
      <Field label={t('cb.link', 'Live link (Instagram, YouTube…)')}><Input type="url" value={d.url} onChange={(e: any) => setD({ ...d, url: e.target.value })} placeholder="https://" /></Field>
      <Field label={t('cb.or_file', 'Or upload a file')} optional><input type="file" accept="image/*,application/pdf,video/mp4,video/quicktime" onChange={(e) => setD({ ...d, file: e.target.files?.[0] ?? null })} className="text-sm" /></Field>
      <Field label={t('cb.note', 'Note for the brand')} optional><Textarea rows={3} value={d.note} onChange={(e: any) => setD({ ...d, note: e.target.value })} /></Field>
    </div>
  </Modal>;
}
