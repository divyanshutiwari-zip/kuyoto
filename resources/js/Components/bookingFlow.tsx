import { Link } from '@inertiajs/react';
import { StateBadge } from './booking';
import { I } from './ui';
import { Journey } from './app';
import { cx, rupees } from '@/lib/format';

/**
 * One place that turns a booking state into plain words for each side:
 * what is happening, what happens next, and which colour/icon to show.
 */
export const JOURNEY_KEYS = ['requested', 'accepted', 'paid', 'in_progress', 'delivered', 'done'] as const;
const AT: Record<string, number> = { requested: 0, countered: 0, accepted: 1, payment_pending: 1, paid: 2, in_progress: 3, revision_requested: 3, delivered: 4, approved: 5, payout_released: 5, completed: 5, resolved: 5 };
export const DEAD = ['cancelled', 'rejected', 'expired', 'refunded', 'disputed'];
export const isDone = (s: string) => ['approved', 'payout_released', 'completed', 'resolved'].includes(s);

export function BookingJourney({ state, t }: { state: string; t: any }) {
  const steps = [
    { label: t('jr.sent', 'Sent'), icon: 'paper-plane' }, { label: t('jr.accepted', 'Accepted'), icon: 'handshake' }, { label: t('jr.paid', 'Paid'), icon: 'lock' },
    { label: t('jr.working', 'Working'), icon: 'clapperboard' }, { label: t('jr.delivered', 'Delivered'), icon: 'box-open' }, { label: t('jr.done', 'Done'), icon: 'flag-checkered' },
  ];
  return <Journey steps={steps} at={AT[state] ?? 0} dead={DEAD.includes(state)} />;
}

const when = (iso?: string | null) => iso ? new Date(iso).toLocaleString('en-IN', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' }) : '';

export type Status = { tone: string; icon: string; title: string; text: string };

export function brandStatus(b: any, money: any, t: any): Status {
  const n = b.creator?.name?.split(' ')[0] ?? t('common.creator', 'The creator');
  switch (b.state) {
    case 'requested': return { tone: 'info', icon: 'hourglass-half', title: t('bs.requested', 'Request sent — waiting for :n', { n }), text: t('bs.requested_t', 'You pay nothing yet. :n usually replies within a day:d.', { n, d: b.expires ? ' · ' + t('bs.expires', 'expires :d', { d: when(b.expires) }) : '' }) };
    case 'countered': return { tone: 'accent', icon: 'comments-dollar', title: t('bs.countered', ':n suggested :p', { n, p: rupees(money.total) }), text: t('bs.countered_t', 'Accept the new price to go to payment, or cancel if it doesn’t work for you.') };
    case 'accepted': case 'payment_pending': return { tone: 'brand', icon: 'circle-check', title: t('bs.accepted', ':n said yes! Pay to confirm', { n }), text: t('bs.accepted_t', 'Kuyoto keeps your money safe. :n is paid only after you approve the post.', { n }) };
    case 'paid': return { tone: 'brand', icon: 'lock', title: t('bs.paid', 'Booked & paid', {}), text: t('bs.paid_t', ':n will start now:d. We’ll ping you when it’s delivered.', { n, d: b.due ? ' — ' + t('bs.due', 'due :d', { d: b.due }) : '' }) };
    case 'in_progress': return { tone: 'info', icon: 'clapperboard', title: t('bs.working', ':n is working on it', { n }), text: b.due ? t('bs.working_due', 'Expected by :d. Nothing to do right now.', { d: b.due }) : t('bs.working_t', 'Nothing to do right now — you’ll get a notification on delivery.') };
    case 'revision_requested': return { tone: 'pop', icon: 'rotate', title: t('bs.revision', 'Changes requested'), text: t('bs.revision_t', ':n is making your changes and will send a new version.', { n }) };
    case 'delivered': return { tone: 'accent', icon: 'box-open', title: t('bs.delivered', 'Delivered — check & approve'), text: b.auto_approve_at ? t('bs.delivered_t', 'Approve it or ask for changes. It auto-approves on :d.', { d: when(b.auto_approve_at) }) : t('bs.delivered_t2', 'Approve it or ask for changes.') };
    case 'disputed': return { tone: 'danger', icon: 'gavel', title: t('bs.disputed', 'Problem reported'), text: t('bs.disputed_t', 'Our team is reviewing it. Money stays on hold until it’s sorted.') };
    case 'cancelled': case 'rejected': case 'expired': case 'refunded': return { tone: 'muted', icon: 'circle-xmark', title: t('bs.closed_' + b.state, { cancelled: 'Booking cancelled', rejected: 'Request declined', expired: 'Request expired', refunded: 'Refunded' }[b.state as string] as string), text: b.cancel_reason || t('bs.closed_t', 'If you paid, the refund goes back to your account automatically. Try a similar creator.') };
    default: return { tone: 'brand', icon: 'flag-checkered', title: t('bs.done', 'All done'), text: b.reviewed ? t('bs.done_t2', 'Thanks for rating. Book :n again any time.', { n }) : t('bs.done_t', 'How was it? A quick rating helps other businesses — and :n.', { n }) };
  }
}

export function creatorStatus(b: any, money: any, t: any): Status {
  const n = b.brand?.name ?? t('common.brand', 'The brand');
  switch (b.state) {
    case 'requested': return { tone: 'info', icon: 'bell', title: t('cs.requested', 'New request from :n', { n }), text: t('cs.requested_t', 'You’d get :p. Accept, suggest another price, or decline:d.', { p: rupees(money.net || money.rate), d: b.expires ? ' — ' + t('cs.reply_by', 'reply by :d', { d: when(b.expires) }) : '' }) };
    case 'countered': return { tone: 'accent', icon: 'comments-dollar', title: t('cs.countered', 'Your price was sent'), text: t('cs.countered_t', 'Waiting for :n to accept your new price.', { n }) };
    case 'accepted': case 'payment_pending': return { tone: 'accent', icon: 'hourglass-half', title: t('cs.wait_pay', 'Accepted — waiting for payment'), text: t('cs.wait_pay_t', 'Don’t start yet. We’ll notify you the moment :n pays.', { n }) };
    case 'paid': return { tone: 'brand', icon: 'lock', title: t('cs.paid', 'Paid — you can start'), text: t('cs.paid_t', 'Money is safe with Kuyoto. Tap “Start work” so :n knows you’re on it.', { n }) };
    case 'in_progress': return { tone: 'info', icon: 'clapperboard', title: t('cs.working', 'You’re working on it'), text: b.due ? t('cs.working_due', 'Deliver by :d. Share the live link when it’s posted.', { d: b.due }) : t('cs.working_t', 'Share the live link (or file) when it’s posted.') };
    case 'revision_requested': return { tone: 'pop', icon: 'rotate', title: t('cs.revision', 'Changes requested'), text: t('cs.revision_t', 'Read the note below, update and deliver again.') };
    case 'delivered': return { tone: 'accent', icon: 'box-open', title: t('cs.delivered', 'Delivered — waiting for approval'), text: b.auto_approve_at ? t('cs.delivered_t', 'If :n does nothing, it auto-approves on :d.', { n, d: when(b.auto_approve_at) }) : t('cs.delivered_t2', 'Waiting for :n to approve.', { n }) };
    case 'disputed': return { tone: 'danger', icon: 'gavel', title: t('bs.disputed', 'Problem reported'), text: t('cs.disputed_t', 'Our team is reviewing. Add any proof in the problem section.') };
    case 'cancelled': case 'rejected': case 'expired': case 'refunded': return { tone: 'muted', icon: 'circle-xmark', title: t('cs.closed', 'This booking is closed'), text: b.cancel_reason || t('cs.closed_t', 'No action needed.') };
    default: return { tone: 'brand', icon: 'sack-dollar', title: t('cs.done', 'Approved — payment on its way'), text: t('cs.done_t', ':p is added to your earnings. Withdraw from Earnings.', { p: rupees(money.net) }) };
  }
}

/** One-line "what to do" hint for list rows. */
export function nextHint(viewer: 'brand' | 'creator', state: string, t: any): { text: string; urgent: boolean } | null {
  if (viewer === 'brand') {
    if (state === 'countered') return { text: t('nh.counter', 'New price — accept?'), urgent: true };
    if (state === 'accepted' || state === 'payment_pending') return { text: t('nh.pay', 'Pay to confirm'), urgent: true };
    if (state === 'delivered') return { text: t('nh.review', 'Review & approve'), urgent: true };
    if (state === 'requested') return { text: t('nh.wait', 'Waiting for reply'), urgent: false };
    if (state === 'in_progress' || state === 'paid' || state === 'revision_requested') return { text: t('nh.working', 'Creator is working'), urgent: false };
    return null;
  }
  if (state === 'requested') return { text: t('nh.reply', 'Reply now'), urgent: true };
  if (state === 'paid') return { text: t('nh.start', 'Paid — start work'), urgent: true };
  if (state === 'revision_requested') return { text: t('nh.changes', 'Make changes'), urgent: true };
  if (state === 'in_progress') return { text: t('nh.deliver', 'Deliver when ready'), urgent: false };
  if (state === 'accepted' || state === 'payment_pending') return { text: t('nh.wait_pay', 'Waiting for payment'), urgent: false };
  if (state === 'delivered') return { text: t('nh.wait_approve', 'Waiting for approval'), urgent: false };
  return null;
}


/** Booking list item: who, what, how much — and the one thing to do next, highlighted when it's on you. */
export function BookingCard({ b, href, viewer, t }: { b: any; href: string; viewer: 'brand' | 'creator'; t: any }) {
  const hint = nextHint(viewer, b.state, t);
  return <Link href={href} className={cx('card p-3.5 sm:p-4 flex gap-3.5 items-center transition active:scale-[.99] hover:border-linestrong', hint?.urgent && 'border-brand/50 shadow-[inset_3px_0_0_rgb(var(--brand))]')}>
    <img src={b.other?.avatar || '/images/avatar-placeholder.svg'} alt="" className="size-12 rounded-xl object-cover bg-surface2 shrink-0" />
    <div className="flex-1 min-w-0">
      <div className="flex items-center gap-2"><span className="font-semibold truncate">{b.other?.name}</span><span className="text-[11px] text-muted shrink-0">· {b.at}</span></div>
      <div className="text-sm text-ink/75 truncate">{b.title}</div>
      <div className="mt-1.5 flex items-center gap-2 flex-wrap">
        {hint ? <span className={cx('inline-flex items-center gap-1 text-xs font-semibold', hint.urgent ? 'text-brandink' : 'text-muted')}>{hint.urgent && <span className="size-1.5 rounded-full bg-brand animate-pulse" />}{hint.text}</span> : <StateBadge s={b.state} />}
        {b.due && <span className="text-[11px] text-muted"><I n="calendar" /> {b.due}</span>}
      </div>
    </div>
    <div className="text-right shrink-0"><div className="font-display font-bold tabular-nums">{rupees(b.amount)}</div><I n="chevron-right" className="text-[11px] text-muted mt-1" /></div>
  </Link>;
}
