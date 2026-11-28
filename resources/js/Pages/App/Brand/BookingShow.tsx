import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import BookingExtrasPanel from '@/Components/BookingExtrasPanel';
import { Deliverables, DisputeModal, ReviewModal, StateBadge, Timeline, VenueCard } from '@/Components/booking';
import { ListGroup, ListRow, StatusHero, StickyAction } from '@/Components/app';
import { BookingJourney, brandStatus, DEAD, isDone } from '@/Components/bookingFlow';
import { Alert, Avatar, Button, Card, Check, Field, I, Input, Modal, PageHeader, Select, Textarea, Title, Toggle } from '@/Components/ui';
import { api } from '@/lib/http';
import { pay } from '@/lib/checkout';
import { deliverableLabel, rupees } from '@/lib/format';
import { confirm, toast } from '@/lib/swal';
import { useT } from '@/lib/i18n';

export default function BrandBookingShow({ booking: b, money, timeline, deliverables, actions, unlocked, wallet, extras }: any) {
  const t = useT();
  const [checkout, setCheckout] = useState(false);
  const [review, setReview] = useState(false);
  const [dispute, setDispute] = useState(false);
  const url = `/app/bookings/${b.id}`;
  const post = (path: string, data: any = {}) => router.post(`${url}/${path}`, data, { preserveScroll: true });
  const can = (a: string) => actions.includes(a);
  const ask = async (title: string, path: string, field: string, ph: string, danger = false) => { const v = await confirm(title, '', { input: 'textarea', placeholder: ph, danger, confirm: t('common.continue', 'Continue') }); if (v) post(path, { [field]: v }); };
  const st = brandStatus(b, money, t);
  const again = `/@${b.creator.username}?book=1${b.rate_card_id ? `&pkg=${b.rate_card_id}` : ''}`;
  const approve = async () => (await confirm(t('bk.approve_q', 'Approve and release payment?'), t('bk.approve_text', 'The creator gets paid. This can’t be undone.'))) && post('approve');
  const changes = () => ask(t('bk.revision_q', 'What should change?'), 'revision', 'feedback', t('bk.revision_ph', 'Be specific: timestamps, text, music…'));

  // The one thing to do now — shown in the status card and in the phone's sticky bar.
  const primary = b.state === 'countered' ? <Button className="flex-1" onClick={() => post('accept-counter')} icon="check">{t('bk.accept_price', 'Accept :p', { p: rupees(money.total) })}</Button>
    : can('pay') ? <Button className="flex-1" onClick={() => setCheckout(true)} icon="lock">{t('bk.pay', 'Pay :p', { p: rupees(money.total) })}</Button>
    : b.state === 'delivered' ? <><Button variant="outline" className="flex-1" onClick={changes} icon="rotate">{t('bk.changes_short', 'Changes')}</Button><Button className="flex-1" onClick={approve} icon="check">{t('bk.approve_short', 'Approve')}</Button></>
    : can('review') ? <Button className="flex-1" icon="star" onClick={() => setReview(true)}>{t('bk.leave_review', 'Rate the creator')}</Button>
    : isDone(b.state) || DEAD.includes(b.state) ? <Button className="flex-1" href={again} icon="rotate-right">{t('bk.book_again', 'Book again')}</Button>
    : null;

  return <div className="max-w-5xl mx-auto">
    <Title>{b.title}</Title>
    <PageHeader back="/app/bookings" title={b.title} sub={<span className="flex flex-wrap items-center gap-2"><StateBadge s={b.state} /><span className="text-sm">#{b.id.slice(-8)}</span>{b.campaign && <Link href={`/app/campaigns/${b.campaign.id}`} className="text-sm text-brandink">{b.campaign.title}</Link>}</span>}
      actions={b.conversation && <Button href={`/app/chat/${b.conversation}`} variant="outline" icon="comments">{t('bk.chat', 'Chat')}</Button>} />

    <div className="grid gap-5 lg:grid-cols-[1fr_340px]">
      <div className="space-y-5 min-w-0">
        <StatusHero tone={st.tone} icon={st.icon} title={st.title} text={st.text}>{primary && <div className="hidden lg:flex gap-2 w-full sm:w-auto">{primary}</div>}</StatusHero>
        <div className="card p-4 sm:p-5"><BookingJourney state={b.state} t={t} /></div>
        <BookingExtrasPanel x={extras} viewer="brand" />

        {b.state === 'delivered' && <Card className="border-accent/40"><h2 className="font-display text-lg font-bold mb-4">{t('bk.review_delivery', 'Review the delivery')}</h2><Deliverables items={deliverables.slice(0, 1)} /></Card>}

        <ListGroup title={t('bk.details', 'Booking details')}>
          <ListRow img={<Avatar src={b.creator.avatar} name={b.creator.name} size={40} />} href={`/@${b.creator.username}`} label={b.creator.name} sub={b.creator.city} />
          <div className="px-4 py-3.5"><div className="text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">{t('bk.brief', 'Brief')}</div><p className="whitespace-pre-line leading-relaxed text-[15px]">{b.brief}</p>
            {b.deliverables?.length > 0 && <div className="mt-3 flex flex-wrap gap-2">{b.deliverables.map((d: any, i: number) => <span key={i} className="chip">{d.qty ?? 1} × {deliverableLabel(d.type)}</span>)}</div>}</div>
          <ListRow icon="calendar" label={t('bk.due', 'Due')} right={b.due ?? t('wz.any_day', 'Any day')} chevron={false} />
          <ListRow icon="copyright" label={t('bk.usage', 'Usage rights')} right={`${b.usage_days} ${t('common.days', 'days')}`} chevron={false} />
          {b.is_barter && <ListRow icon="gift" tone="accent" label={t('barter.short', 'Barter')} chevron={false} />}
          {b.draft_required && <ListRow icon="eye" label={t('draft.ask', 'Show me a draft before posting')} chevron={false} />}
        </ListGroup>
        <VenueCard v={b.venue} />
        {deliverables.length > 0 && b.state !== 'delivered' && <Card><h2 className="font-display text-lg font-bold mb-4">{t('bk.deliveries', 'Deliveries')}</h2><Deliverables items={deliverables} /></Card>}
        {unlocked?.length > 0 && <Card><h2 className="font-display text-lg font-bold mb-3"><I n="lock-open" className="text-brand" /> {t('bk.unlocked', 'Creator socials')}</h2>
          <ul className="space-y-2">{unlocked.map((s: any) => <li key={s.platform}><a href={s.url} target="_blank" rel="noopener nofollow" className="text-brandink capitalize">{s.platform}: @{s.handle}</a></li>)}</ul></Card>}
        <details className="card group"><summary className="flex items-center justify-between cursor-pointer list-none p-4 sm:p-5 font-display text-lg font-bold">{t('bk.history', 'History')}<I n="chevron-down" className="text-sm text-muted group-open:rotate-180 transition" /></summary><div className="px-4 sm:px-5 pb-5"><Timeline items={timeline} /></div></details>
      </div>

      <aside className="space-y-4 lg:sticky lg:top-24 self-start">
        <Card><h2 className="font-semibold mb-3">{t('bk.price', 'Price')}</h2>
          {money.show_fee_line ? <dl className="space-y-2 text-sm"><div className="flex justify-between"><dt className="text-muted">{t('bk.creator_fee', 'Creator package')}</dt><dd>{rupees(money.rate)}</dd></div>
            <div className="flex justify-between"><dt className="text-muted">{t('bk.platform_fee', 'Platform & protection fee')}</dt><dd>{rupees(money.fee)}</dd></div>
            <div className="flex justify-between"><dt className="text-muted">{t('bk.gst', 'GST on fees')}</dt><dd>{rupees(money.gst)}</dd></div>
            {money.discount > 0 && <div className="flex justify-between text-success"><dt>{t('bk.discount', 'Discount')}</dt><dd>−{rupees(money.discount)}</dd></div>}
            <div className="flex justify-between pt-2 border-t border-line font-semibold text-base"><dt>{t('bk.total', 'Total')}</dt><dd className="font-display text-xl">{rupees(money.total)}</dd></div></dl>
            : <div className="font-display text-3xl font-extrabold">{rupees(money.total)}</div>}
          <p className="text-xs text-muted mt-3"><I n="shield-halved" className="text-brand" /> {b.paid ? t('bk.held_now', 'Paid :d — held safely until you approve.', { d: b.paid_at ?? '' }) : t('bk.invoice_note', 'Itemised GST invoice available after payment.')}</p>
        </Card>
        {(can('cancel') || can('dispute') || b.policy || (isDone(b.state) && !can('review'))) && <ListGroup title={t('bk.more', 'More options')}>
          {isDone(b.state) && <ListRow href={again} icon="rotate-right" tone="brand" label={t('bk.book_again', 'Book again')} sub={t('bk.book_again_sub', 'Same creator, same package — 1 minute.')} />}
          {can('cancel') && <ListRow onClick={() => ask(t('bk.cancel_q', 'Cancel this booking?'), 'cancel', 'reason', t('bk.cancel_ph', 'Reason (shared with the creator)'), true)} icon="ban" label={t('bk.cancel', 'Cancel booking')} danger />}
          {can('dispute') && <ListRow onClick={() => setDispute(true)} icon="triangle-exclamation" label={t('bk.dispute', 'Report a problem')} danger />}
          {b.policy && <details className="px-4 py-3 text-sm"><summary className="cursor-pointer text-muted">{t('bk.policy', 'Cancellation policy')}</summary><p className="mt-2 whitespace-pre-line text-xs text-muted">{b.policy}</p></details>}
        </ListGroup>}
      </aside>
    </div>
    {primary && <StickyAction desktop={false}>{primary}</StickyAction>}
    {checkout && <Checkout b={b} money={money} wallet={wallet} onClose={() => setCheckout(false)} />}
    {review && <ReviewModal onClose={() => setReview(false)} onSubmit={(d: any) => post('review', d)} />}
    {dispute && <DisputeModal onClose={() => setDispute(false)} onSubmit={(d: any) => post('dispute', d)} reasons={['not_delivered', 'poor_quality', 'wrong_content', 'late', 'fraud', 'other']} />}
  </div>;
}

function Checkout({ b, money, wallet, onClose }: any) {
  const t = useT();
  const [code, setCode] = useState('');
  const { firstOffer } = usePage().props as any;
  const [quote, setQuote] = useState<any>(firstOffer ?? null);
  const [useWallet, setUseWallet] = useState(false);
  const [agree, setAgree] = useState(false);
  const [busy, setBusy] = useState(false);
  const total = quote?.total ?? money.total;
  const apply = async () => { try { setQuote(await api(`/app/bookings/${b.id}/coupon`, { body: { code } })); } catch (e: any) { setQuote(firstOffer ?? null); toast(e.message, 'error'); } };
  const go = async () => { setBusy(true); try { pay(await api(`/app/bookings/${b.id}/checkout`, { body: { coupon: quote && quote !== firstOffer ? code : null, wallet: useWallet, agree } }), { name: b.title }); } catch (e: any) { toast(e.message, 'error'); setBusy(false); } };
  return <Modal open onClose={onClose} title={t('bk.checkout', 'Confirm & pay')} footer={<Button size="lg" className="w-full" loading={busy} disabled={!agree} onClick={go} icon="lock">{t('bk.pay', 'Pay :p', { p: rupees(total) })}</Button>}>
    <div className="space-y-4">
      <div className="flex gap-2"><Input value={code} onChange={(e: any) => setCode(e.target.value.toUpperCase())} placeholder={t('bk.coupon', 'Coupon code')} /><Button variant="soft" onClick={apply} disabled={!code}>{t('bk.apply', 'Apply')}</Button></div>
      {quote && <Alert tone="success"><I n="gift" /> {quote.label}: −{rupees(quote.discount)}</Alert>}
      {wallet >= total && <Toggle checked={useWallet} onChange={setUseWallet} label={t('bk.use_wallet', 'Pay from wallet')} help={t('bk.wallet_bal', 'Balance :b', { b: rupees(wallet) })} />}
      <div className="rounded-md bg-surface2 p-4 flex justify-between items-center"><span className="text-muted">{t('bk.total', 'Total')}</span><span className="font-display text-2xl font-extrabold">{rupees(total)}</span></div>
      <Check checked={agree} onChange={setAgree} label={t('bk.agree', 'I agree to the booking terms and cancellation policy')} />
      <p className="text-xs text-muted"><I n="shield-halved" className="text-brand" /> {t('bk.secure', 'Payment goes to a licensed escrow partner. The creator is paid only after you approve.')}</p>
    </div>
  </Modal>;
}
