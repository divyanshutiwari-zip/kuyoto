<?php

namespace App\Domain\Booking;

use App\Domain\Audit\Audit;
use App\Domain\Growth\Coupons;
use App\Domain\Invoices\Invoices;
use App\Domain\Ledger\Ledger;
use App\Domain\Ledger\Wallets;
use App\Domain\Notify\Notifier;
use App\Domain\Payments\PaymentService;
use App\Domain\Pricing\Pricing;
use App\Domain\Settings\Entitlements;
use App\Domain\Trust\TrustScore;
use App\Domain\Verification\VerificationRules;
use App\Models\Booking;
use App\Models\BookingFinancial;
use App\Models\BookingUnlock;
use App\Models\Conversation;
use App\Models\Dispute;
use App\Models\Influencer;
use App\Models\MgmtDeal;
use App\Models\Payment;
use App\Models\RateCard;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Every booking transition goes through here: guard → state → event → audit → notify → timers. */
class BookingService
{
    public function __construct(private readonly BookingStateMachine $sm, private readonly Notifier $notify, private readonly Audit $audit)
    {
    }

    public function request(User $brand, Influencer $creator, array $d): Booking
    {
        $rules = app(VerificationRules::class);
        if ($m = $rules->missing($brand, 'booking.create')) {
            throw ValidationException::withMessages(['verify' => __('ui.verify.needed', ['items' => implode(', ', $m)])]);
        }
        if (! $creator->isActive() || $creator->isHidden() || ! $rules->passes($creator, 'booking.receive')) {
            throw ValidationException::withMessages(['creator' => __('ui.booking.creator_unavailable')]);
        }
        if (! app(\App\Domain\Geo\Geo::class)->isLive($creator->city_id)) {
            throw ValidationException::withMessages(['creator' => __('ui.geo.city_not_live')]);
        }
        if ($creator->vacation_mode && (! $creator->vacation_until || $creator->vacation_until->isFuture())) {
            throw ValidationException::withMessages(['creator' => __('ui.booking.on_vacation')]);
        }
        if (feature('unpaid_dues_lock') && $creator->commission_due > (int) setting('commerce.max_commission_due', 0)) {
            throw ValidationException::withMessages(['creator' => __('ui.booking.creator_unavailable')]);
        }
        $ent = app(Entitlements::class);
        $thisMonth = Booking::where('user_id', $brand->id)->where('created_at', '>=', now()->startOfMonth())->count();
        if (! $ent->within($brand, 'brand.bookings_per_month', $thisMonth)) {
            throw ValidationException::withMessages(['plan' => __('ui.plan.limit_reached')]);
        }
        $barter = ! empty($d['is_barter']);
        if ($barter && (! feature('barter', $brand) || ! $creator->accepts_barter)) {
            throw ValidationException::withMessages(['creator' => __('ui.barter.not_accepted')]);
        }
        // Fake-booking guard (Superadmin → Settings → Security).
        $risk = app(\App\Domain\Security\BookingRisk::class)->assess($brand, $creator, (string) ($d['brief'] ?? ''));
        if ($risk['action'] === 'block') {
            app(\App\Domain\Security\Shield::class)->log('booking_blocked', request(), $risk, null, $brand);
            throw ValidationException::withMessages(['risk' => __('ui.security.blocked')]);
        }
        $d['_risk'] = $risk;
        $card = ! $barter && isset($d['rate_card_id']) ? RateCard::where('influencer_id', $creator->id)->where('is_active', true)->findOrFail($d['rate_card_id']) : null;
        $rate = $barter ? 0 : ($card?->rate ?? (int) ($d['rate'] ?? $creator->starting_rate));

        return DB::transaction(function () use ($brand, $creator, $d, $card, $rate, $barter) {
            $b = Booking::create([
                'user_id' => $brand->id, 'influencer_id' => $creator->id, 'campaign_id' => $d['campaign_id'] ?? null, 'rate_card_id' => $card?->id,
                'title' => $d['title'] ?? ($card ? __('ui.deliverable.'.$card->deliverable) : __('ui.booking.custom')),
                'brief' => $d['brief'] ?? null, 'deliverables' => $d['deliverables'] ?? ($card ? [['type' => $card->deliverable, 'qty' => 1]] : []),
                'quoted_rate' => $rate, 'state' => 'requested', 'due_date' => $d['due_date'] ?? null,
                'usage_rights_days' => $card?->usage_rights_days ?? (int) setting('commerce.default_usage_days', 30),
                'cancellation_policy_snapshot' => (string) setting('commerce.cancellation_policy', ''), 'terms_snapshot' => (string) setting('commerce.booking_terms', ''),
                'expires_at' => now()->addHours((int) setting('commerce.request_expiry_hours', 48)),
                'is_barter' => $barter, 'offline' => $barter, 'barter_offer' => $barter ? ($d['barter_offer'] ?? null) : null, 'barter_value' => $barter ? (int) ($d['barter_value'] ?? 0) : 0,
                'draft_required' => ! empty($d['draft_required']) && feature('draft_approval', $brand), 'repeat_of_id' => $d['repeat_of_id'] ?? null, 'client_id' => $d['client_id'] ?? null,
                'venue_type' => $d['venue_type'] ?? null, 'venue_address' => $d['venue_address'] ?? null, 'venue_lat' => $d['venue_lat'] ?? null, 'venue_lng' => $d['venue_lng'] ?? null,
                'venue_accuracy_m' => $d['venue_accuracy_m'] ?? null, 'venue_captured_at' => isset($d['venue_lat']) ? now() : null,
                'risk_score' => $d['_risk']['score'], 'risk_reasons' => $d['_risk']['reasons'] ?: null, 'held_for_review_at' => $d['_risk']['action'] === 'hold' ? now() : null,
                'squad_id' => $d['squad_id'] ?? null, 'retainer_id' => $d['retainer_id'] ?? null,
            ]);
            if ($barter) {
                $b->forceFill(['title' => $d['title'] ?? __('ui.barter.title')])->save();
            }
            $this->event($b, null, 'requested', $brand);
            $conv = Conversation::firstOrCreate(['user_id' => $brand->id, 'influencer_id' => $creator->id, 'booking_id' => $b->id]);
            if ($b->held_for_review_at) {
                // Quick safety check first — the creator only hears about it once Kuyoto approves it.
                app(\App\Domain\Security\Shield::class)->log('booking_held', request(), ['booking' => $b->id] + $d['_risk'], null, $brand);
                $this->notify->send($brand, 'booking.held', ['url' => route('brand.bookings.show', $b)]);

                return $b;
            }
            app(\App\Domain\Chat\Chat::class)->autoReply($conv);
            $this->notifyCreatorOfRequest($b);

            return $b;
        });
    }

    public function notifyCreatorOfRequest(Booking $b): void
    {
        $brand = $b->user;
        $this->notify->send($b->influencer, 'booking.requested', ['brand' => $brand?->business_name ?: $brand?->name, 'title' => $b->title, 'package' => $b->title ?: __('ui.notify.a_package'), 'url' => route('creator.bookings.show', $b)]);
    }

    /** Superadmin → Security: release a held request to the creator, or turn it down. */
    public function review(Booking $b, bool $approve, ?string $note = null): Booking
    {
        if (! $b->held_for_review_at || $b->state !== 'requested') {
            return $b;
        }
        if ($approve) {
            $b->forceFill(['held_for_review_at' => null, 'expires_at' => now()->addHours((int) setting('commerce.request_expiry_hours', 48))])->save();
            $conv = Conversation::where('booking_id', $b->id)->first();
            $conv && app(\App\Domain\Chat\Chat::class)->autoReply($conv);
            $this->notifyCreatorOfRequest($b);

            return $b;
        }
        $b->forceFill(['held_for_review_at' => null])->save();

        return $this->move($b, 'rejected', null, $note ?: 'Not approved by Kuyoto safety review');
    }

    public function counter(Influencer $c, Booking $b, int $rate, ?string $note): Booking
    {
        $this->own($c, $b);
        $b->counter_rate = $rate;

        return $this->move($b, 'countered', $c, $note, fn () => $this->notify->send($b->user, 'booking.countered', ['creator' => $c->name, 'url' => route('brand.bookings.show', $b)]));
    }

    public function accept(object $actor, Booking $b): Booking
    {
        $this->own($actor, $b);
        if ($actor instanceof User && $b->state === 'countered') {
            $b->quoted_rate = (int) $b->counter_rate;
        } elseif ($actor instanceof User) {
            throw ValidationException::withMessages(['state' => __('ui.booking.illegal')]);
        }
        $b->expires_at = now()->addHours((int) setting('commerce.payment_window_hours', 72));

        return $this->move($b, 'accepted', $actor, null, fn () => $this->notify->send($b->user, 'booking.accepted', ['creator' => $b->influencer->name, 'url' => route('brand.bookings.show', $b)]));
    }

    public function reject(object $actor, Booking $b, ?string $reason): Booking
    {
        $this->own($actor, $b);
        $b->cancel_reason = $reason;

        return $this->move($b, 'rejected', $actor, $reason, fn () => $this->notify->send($actor instanceof User ? $b->influencer : $b->user, 'booking.rejected', ['creator' => $b->influencer?->name, 'brand' => $b->user?->business_name ?: $b->user?->name, 'title' => $b->title, 'url' => $actor instanceof User ? route('creator.bookings.show', $b) : route('brand.bookings.show', $b)]));
    }

    /** Brand checkout: freezes the price snapshot, then opens a gateway order (or pays from wallet). */
    public function checkout(User $brand, Booking $b, ?string $couponCode, bool $useWallet): array
    {
        $this->own($brand, $b);
        if (! in_array($b->state, ['accepted', 'payment_pending'], true)) {
            throw ValidationException::withMessages(['state' => __('ui.booking.illegal')]);
        }
        return DB::transaction(function () use ($brand, $b, $couponCode, $useWallet) {
            $discount = 0;
            $coupon = null;
            if ($couponCode) {
                [$coupon, $discount] = app(Coupons::class)->quote($couponCode, $brand, 'booking', $b->quoted_rate);
            }
            // Automatic first-booking offer (Settings → Pricing) — the better of coupon vs offer wins, never both.
            $first = app(\App\Domain\Pricing\FairPrice::class)->firstBookingDiscount($brand, (int) $b->quoted_rate);
            if ($first > $discount) {
                [$coupon, $discount] = [null, $first];
            }
            $bd = app(Pricing::class)->breakdown($b->quoted_rate, $b->influencer, 0, $discount);
            BookingFinancial::where('booking_id', $b->id)->delete() ?: null; // not paid yet → re-snapshot allowed
            BookingFinancial::create(['booking_id' => $b->id, 'coupon_id' => $coupon?->id] + $bd->snapshot());
            if ($b->state === 'accepted') {
                $this->move($b, 'payment_pending', $brand);
            }
            $payments = app(PaymentService::class);
            if ($useWallet) {
                $payments->payFromWallet($b, $brand, $bd->brandPaysTotal);

                return ['paid' => true];
            }

            return $payments->start($b, $brand, $bd->brandPaysTotal) + ['paid' => false];
        });
    }

    /** Barter collab: no creator payment. Brand confirms after the creator accepts (optional small platform fee from wallet). */
    public function confirmBarter(User $brand, Booking $b): Booking
    {
        $this->own($brand, $b);
        if (! $b->is_barter || $b->state !== 'accepted') {
            throw ValidationException::withMessages(['state' => __('ui.booking.illegal')]);
        }

        return DB::transaction(function () use ($brand, $b) {
            $fee = (int) setting('addons.barter_fee', 0);
            $gstPct = (float) setting('commerce.gst_percent', 18);
            $gst = (int) round($fee * $gstPct / 100);
            BookingFinancial::where('booking_id', $b->id)->delete();
            BookingFinancial::create(['booking_id' => $b->id, 'influencer_rate' => 0, 'extras_amount' => 0, 'brand_markup' => 0, 'platform_fee' => $fee, 'gst_on_fees' => $gst, 'coupon_discount' => 0,
                'brand_pays_total' => $fee + $gst, 'influencer_commission' => 0, 'influencer_net_payout' => 0, 'platform_revenue' => $fee, 'markup_percent' => 0, 'commission_percent' => 0, 'gst_percent' => $gstPct, 'rule_source' => 'barter']);
            if ($fee + $gst > 0) {
                try {
                    app(Wallets::class)->debit($brand, $fee + $gst, 'barter_fee', $b);
                } catch (\Throwable $e) {
                    throw ValidationException::withMessages(['wallet' => $e->getMessage()]);
                }
                app(Ledger::class)->post([['brand_wallet', $fee + $gst, 0], ['platform_revenue', 0, $fee], ['gst_payable', 0, $gst]], $b, 'barter fee '.$b->public_id);
            }
            $this->move($b, 'payment_pending', $brand);
            $b->paid_at = now();
            $this->move($b, 'paid', $brand, 'barter confirmed');
            BookingUnlock::firstOrCreate(['booking_id' => $b->id], ['user_id' => $b->user_id, 'influencer_id' => $b->influencer_id, 'unlocked_at' => now()]);
            $this->notify->send($b->influencer, 'booking.paid', ['brand' => $b->user?->business_name ?: $b->user?->name, 'title' => $b->title, 'url' => route('creator.bookings.show', $b)]);

            return $b;
        });
    }

    /** Called by PaymentService::settle (checkout or webhook, idempotent). */
    public function markPaid(Booking $b, Payment $p, string $source = 'gateway_clearing'): void
    {
        $b->refresh();
        if ($b->isPaid()) {
            return;
        }
        $f = $b->financials;
        app(Ledger::class)->post([
            [$source, $f->brand_pays_total, 0],
            ['escrow_creator_payable', 0, $f->influencer_net_payout],
            ['platform_revenue', 0, $f->platform_revenue],
            ['gst_payable', 0, $f->gst_on_fees],
        ], $b, 'booking paid '.$b->public_id);
        app(Wallets::class)->credit($b->influencer, $f->influencer_net_payout, 'earning', $b, pending: true);
        if ($f->coupon_id) {
            app(Coupons::class)->redeem($f->coupon_id, $b->user, $b, $f->coupon_discount);
        }
        $b->paid_at = now();
        $this->move($b, 'paid', $b->user);
        BookingUnlock::firstOrCreate(['booking_id' => $b->id], ['user_id' => $b->user_id, 'influencer_id' => $b->influencer_id, 'unlocked_at' => now()]);
        MgmtDeal::firstOrCreate(['influencer_id' => $b->influencer_id, 'booking_id' => $b->id], ['brand_name' => $b->user->business_name ?: $b->user->name, 'value' => $f->influencer_net_payout, 'stage' => 'won', 'source' => 'kuyoto']);
        app(Invoices::class)->forBooking($b);
        $this->notify->send($b->influencer, 'booking.paid', ['brand' => $b->user?->business_name ?: $b->user?->name, 'title' => $b->title, 'url' => route('creator.bookings.show', $b)]);
        $this->notify->send($b->user, 'booking.payment_received', ['title' => $b->title, 'amount' => rupees((int) ($b->financials?->brand_pays_total ?? 0)), 'url' => route('brand.bookings.show', $b)]);
    }

    public function start(Influencer $c, Booking $b): Booking
    {
        $this->own($c, $b);
        $this->move($b, 'in_progress', $c);
        $this->advance($b);

        return $b;
    }

    /** Milestone release (flag `milestone_release`): part of the creator's money is released when work starts. */
    private function advance(Booking $b): void
    {
        $f = $b->financials;
        $net = (int) ($f?->influencer_net_payout ?? 0);
        if ($b->offline || $b->advance_released > 0 || ! feature('milestone_release', $b->influencer) || $net < (int) setting('addons.advance_min_amount', 500000)) {
            return;
        }
        $adv = (int) floor($net * min(90, max(0, (float) setting('addons.advance_release_percent', 30))) / 100);
        if ($adv <= 0) {
            return;
        }
        app(Ledger::class)->post([['escrow_creator_payable', $adv, 0], ['creator_wallet', 0, $adv]], $b, 'advance released '.$b->public_id);
        app(Wallets::class)->release($b->influencer, $adv, $b);
        $b->forceFill(['advance_released' => $adv])->save();
        $this->notify->send($b->influencer, 'booking.advance', ['title' => $b->title, 'amount' => rupees($adv), 'url' => route('creator.earnings')]);
    }

    public function deliver(Influencer $c, Booking $b, array $item): Booking
    {
        $this->own($c, $b);
        if ($b->draft_required && ! $b->drafts()->where('status', 'approved')->exists()) {
            throw ValidationException::withMessages(['draft' => __('ui.draft.needed')]);
        }
        if ($b->state === 'paid') {
            $this->move($b, 'in_progress', $c);
            $this->advance($b);
        }
        $b->deliverableItems()->create(['kind' => $item['kind'] ?? 'link', 'url' => $item['url'] ?? null, 'file_path' => $item['file_path'] ?? null, 'note' => $item['note'] ?? null,
            'version' => (int) $b->deliverableItems()->max('version') + 1]);
        $b->delivered_at = now();
        $b->auto_approve_at = now()->addHours((int) setting('commerce.auto_approve_hours', 72));

        return $this->move($b, 'delivered', $c, $item['note'] ?? null, fn () => $this->notify->send($b->user, 'booking.delivered', ['creator' => $b->influencer?->name, 'title' => $b->title, 'url' => route('brand.bookings.show', $b)]));
    }

    public function requestRevision(User $u, Booking $b, string $feedback): Booking
    {
        $this->own($u, $b);
        $allowed = (int) ($b->rateCard?->revisions ?? setting('commerce.default_revisions', 1));
        if ($b->events()->where('to_state', 'revision_requested')->count() >= $allowed) {
            throw ValidationException::withMessages(['feedback' => __('ui.booking.revisions_used')]);
        }
        $b->deliverableItems()->latest('version')->first()?->update(['status' => 'revision', 'feedback' => $feedback]);
        $b->auto_approve_at = null;

        return $this->move($b, 'revision_requested', $u, $feedback, fn () => $this->notify->send($b->influencer, 'booking.revision', ['brand' => $b->user?->business_name ?: $b->user?->name, 'feedback' => $feedback, 'url' => route('creator.bookings.show', $b)]));
    }

    /** Approve (brand or auto after window) → release payout → complete. */
    public function approve(?User $u, Booking $b): Booking
    {
        if ($u) {
            $this->own($u, $b);
        }
        return DB::transaction(function () use ($u, $b) {
            $b->approved_at = now();
            $b->deliverableItems()->latest('version')->first()?->update(['status' => 'approved']);
            $this->move($b, 'approved', $u, $u ? null : 'auto-approved');
            $this->release($b);

            return $b;
        });
    }

    public function release(Booking $b): void
    {
        $f = $b->financials;
        if ($b->offline) {
            $b->influencer->increment('commission_due', $f->influencer_commission);
        } else {
            $due = max(0, (int) $f->influencer_net_payout - (int) $b->advance_released);
            app(Ledger::class)->post([['escrow_creator_payable', $due, 0], ['creator_wallet', 0, $due]], $b, 'payout released '.$b->public_id);
            app(Wallets::class)->release($b->influencer, $due, $b);
        }
        $this->move($b, 'payout_released', null);
        $b->completed_at = now();
        $this->move($b, 'completed', null);
        app(TrustScore::class)->recompute($b->influencer);
        app(\App\Domain\Growth\Levels::class)->recompute($b->influencer->fresh());
        app(\App\Domain\Growth\Perks::class)->onCompleted($b);
        $this->notify->send($b->influencer, 'booking.completed', ['title' => $b->title, 'amount' => rupees($f->influencer_net_payout), 'url' => route('creator.earnings')]);
        $this->notify->send($b->user, 'booking.review_prompt', ['creator' => $b->influencer->name, 'url' => route('brand.bookings.show', $b)]);
    }

    public function cancel(object $actor, Booking $b, string $reason): Booking
    {
        $this->own($actor, $b);
        $wasPaid = $b->isPaid();
        $fullRefund = $actor instanceof Influencer || $b->state === 'paid';
        $b->cancel_reason = $reason;
        $b->cancelled_at = now();
        $this->move($b, 'cancelled', $actor, $reason);
        if ($wasPaid) {
            $pct = $fullRefund ? 100 : (int) setting('commerce.cancel_refund_percent_after_start', 50);
            $this->refund($b, (int) round($b->financials->brand_pays_total * $pct / 100), 'cancelled: '.$reason, null);
        }
        $this->notify->send($actor instanceof User ? $b->influencer : $b->user, 'booking.cancelled', ['reason' => $reason, 'url' => '/']);

        return $b;
    }

    /** @return int creator share removed from pending */
    public function refund(Booking $b, int $amount, string $reason, ?object $admin): int
    {
        $creatorPart = 0;
        $p = Payment::where('payable_type', $b->getMorphClass())->where('payable_id', $b->id)->where('status', 'paid')->latest()->first();
        $f = $b->financials;
        if ($p && $amount > 0) {
            $rf = app(PaymentService::class)->refund($p, $amount, $reason, $admin);
            $toWallet = $p->gateway === 'wallet' || str_starts_with((string) $rf->gateway_refund_id, 'wallet-credit-');
            $ratio = $amount / max(1, $f->brand_pays_total);
            $creatorPart = (int) round($f->influencer_net_payout * $ratio);
            $gst = (int) round($f->gst_on_fees * $ratio);
            // Money still held for the creator comes back first; an already-released advance is clawed back from their wallet.
            $held = max(0, (int) $f->influencer_net_payout - (int) $b->advance_released);
            $fromHeld = min($creatorPart, $held);
            $claw = $creatorPart - $fromHeld;
            app(Ledger::class)->post([['escrow_creator_payable', $fromHeld, 0], ['creator_wallet', $claw, 0], ['gst_payable', $gst, 0], ['platform_revenue', $amount - $creatorPart - $gst, 0],
                [$toWallet ? 'brand_wallet' : 'gateway_clearing', 0, $amount]], $b, 'refund '.$b->public_id);
            app(Wallets::class)->dropPending($b->influencer, $fromHeld, $b);
            if ($claw > 0) {
                try {
                    app(Wallets::class)->debit($b->influencer, $claw, 'advance_reversed', $b);
                } catch (\Throwable) {
                    $b->influencer->increment('commission_due', $claw); // already withdrawn → becomes a due
                }
            }
        }
        $this->move($b, 'refunded', $admin, $reason);

        return $creatorPart;
    }

    public function dispute(object $actor, Booking $b, string $reason, string $description): Dispute
    {
        $this->own($actor, $b);
        $this->move($b, 'disputed', $actor, $reason);
        $d = Dispute::create(['booking_id' => $b->id, 'raised_by_type' => $actor instanceof User ? 'brand' : 'creator', 'raised_by_id' => $actor->id, 'reason' => $reason, 'description' => $description]);
        $this->notify->send($actor instanceof User ? $b->influencer : $b->user, 'booking.disputed', ['url' => '/']);

        return $d;
    }

    /** Admin decision: refund (full/partial) or release to creator. */
    public function resolveDispute(Dispute $d, string $outcome, int $refundAmount, string $note, object $admin): void
    {
        DB::transaction(function () use ($d, $outcome, $refundAmount, $note, $admin) {
            $b = $d->booking;
            $d->update(['status' => 'resolved_'.$outcome, 'resolution_note' => $note, 'refund_amount' => $refundAmount, 'decided_by' => $admin->id, 'decided_at' => now()]);
            $total = (int) $b->financials->brand_pays_total;
            if (in_array($outcome, ['full_refund', 'partial_refund', 'refund'], true)) {
                $amount = $outcome === 'partial_refund' ? min($refundAmount, $total) : $total;
                $removed = $this->refund($b, $amount, 'dispute: '.$note, $admin);
                $held = max(0, (int) $b->financials->influencer_net_payout - (int) $b->advance_released);
                $rest = $held - min($removed, $held);
                if ($amount < $total && $rest > 0 && ! $b->offline) {
                    // Partial refund: the creator keeps the remainder of their payout.
                    app(Ledger::class)->post([['escrow_creator_payable', $rest, 0], ['creator_wallet', 0, $rest]], $b, 'dispute remainder '.$b->public_id);
                    app(Wallets::class)->release($b->influencer, $rest, $b);
                }
            } else {
                $this->move($b, 'resolved', $admin, $note);
                $this->release($b);
            }
            $this->audit->log('dispute.resolved', $d, null, compact('outcome', 'refundAmount', 'note'), $admin);
        });
    }

    public function expireStale(): int
    {
        $n = 0;
        Booking::whereIn('state', ['requested', 'countered', 'accepted', 'payment_pending'])->where('expires_at', '<', now())->each(function (Booking $b) use (&$n) {
            $this->move($b, 'expired', null, 'auto-expired');
            $n++;
        });

        return $n;
    }

    public function autoApprove(): int
    {
        $n = 0;
        Booking::where('state', 'delivered')->where('auto_approve_at', '<', now())->each(function (Booking $b) use (&$n) {
            $this->approve(null, $b);
            $n++;
        });

        return $n;
    }

    // ---------------------------------------------------------------------
    private function own(object $actor, Booking $b): void
    {
        $ok = ($actor instanceof User && $b->user_id === $actor->id) || ($actor instanceof Influencer && $b->influencer_id === $actor->id) || $actor instanceof \App\Models\Admin;
        abort_unless($ok, 404); // never confirm existence of others' bookings (no IDOR)
    }

    private function move(Booking $b, string $to, ?object $actor, ?string $note = null, ?callable $after = null): Booking
    {
        $from = $b->state;
        if (! $this->sm->can($from, $to)) {
            throw ValidationException::withMessages(['state' => __('ui.booking.illegal')]);
        }
        $b->state = $to;
        $b->save();
        $this->event($b, $from, $to, $actor, $note);
        $this->audit->log('booking.'.$to, $b, ['state' => $from], ['state' => $to], $actor);
        $after && $after();

        return $b;
    }

    private function event(Booking $b, ?string $from, string $to, ?object $actor, ?string $note = null): void
    {
        $b->events()->create(['from_state' => $from, 'to_state' => $to, 'actor_type' => $actor ? (class_basename($actor) === 'Influencer' ? 'creator' : strtolower(class_basename($actor))) : 'system', 'actor_id' => $actor?->id, 'note' => $note]);
    }
}
