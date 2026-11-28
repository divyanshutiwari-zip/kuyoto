<?php

namespace App\Domain\Growth;

use App\Domain\Ledger\Ledger;
use App\Domain\Ledger\Wallets;
use App\Domain\Notify\Notifier;
use App\Models\Booking;
use App\Models\Influencer;
use App\Models\Referral;
use App\Models\Retainer;
use App\Domain\Booking\BookingService;

/** Money perks paid by the platform: brand cashback, ambassador rewards. Plus the monthly-package runner. */
class Perks
{
    /** Called once when a booking completes. Never throws — a perk must not block a payout. */
    public function onCompleted(Booking $b): void
    {
        rescue(fn () => $this->cashback($b), null, true);
        rescue(fn () => $this->ambassador($b), null, true);
    }

    private function cashback(Booking $b): void
    {
        $total = (int) ($b->financials?->brand_pays_total ?? 0);
        if ($b->is_barter || $b->offline || $total <= 0 || ! $b->user || ! feature('cashback', $b->user)) {
            return;
        }
        $amt = min((int) setting('addons.cashback_max', 50000), (int) floor($total * (float) setting('addons.cashback_percent', 2) / 100));
        if ($amt <= 0) {
            return;
        }
        app(Wallets::class)->credit($b->user, $amt, 'cashback', $b);
        app(Ledger::class)->post([['marketing_expense', $amt, 0], ['brand_wallet', 0, $amt]], $b, 'cashback '.$b->public_id);
        app(Notifier::class)->send($b->user, 'cashback.credited', ['amount' => rupees($amt), 'title' => $b->title, 'url' => route('brand.wallet')]);
    }

    /** A city ambassador earns a bounty the first time a creator they recruited completes a booking. */
    private function ambassador(Booking $b): void
    {
        $c = $b->influencer;
        if (! $c || ! feature('ambassadors') || Booking::where('influencer_id', $c->id)->where('state', 'completed')->count() !== 1) {
            return;
        }
        $ref = Referral::where('referred_type', $c->getMorphClass())->where('referred_id', $c->id)->where('referrer_type', $c->getMorphClass())->first();
        $amb = $ref ? Influencer::find($ref->referrer_id) : null;
        $amt = (int) setting('addons.ambassador_bounty', 10000);
        if (! $amb || ! $amb->is_ambassador || $amb->status !== 'active' || $amt <= 0) {
            return;
        }
        app(Wallets::class)->credit($amb, $amt, 'ambassador_reward', $b);
        app(Ledger::class)->post([['marketing_expense', $amt, 0], ['creator_wallet', 0, $amt]], $b, 'ambassador reward');
        app(Notifier::class)->send($amb, 'ambassador.reward', ['amount' => rupees($amt), 'creator' => $c->name, 'url' => route('creator.earnings')]);
    }

    /** Monthly packages: open this month's booking for every due retainer. Returns how many were created. */
    public function runRetainers(): int
    {
        $n = 0;
        foreach (Retainer::with(['user', 'influencer', 'rateCard'])->where('status', 'active')->where('next_run_at', '<=', now())->limit(200)->get() as $r) {
            if ($r->months_total && $r->months_done >= $r->months_total) {
                $r->update(['status' => 'finished']);

                continue;
            }
            try {
                $b = app(BookingService::class)->request($r->user, $r->influencer, ['rate_card_id' => $r->rate_card_id, 'brief' => $r->brief ?: 'Monthly package', 'retainer_id' => $r->id,
                    'title' => ($r->rateCard?->title ?: __('ui.deliverable.'.$r->rateCard?->deliverable)).' · '.now()->format('M Y')]);
                $r->update(['months_done' => $r->months_done + 1, 'next_run_at' => $r->next_run_at->copy()->addMonthNoOverflow()]);
                app(Notifier::class)->send($r->user, 'retainer.due', ['title' => $b->title, 'url' => route('brand.bookings.show', $b)]);
                $n++;
            } catch (\Throwable $e) {
                report($e);
                $r->update(['status' => 'paused']); // creator unavailable / rate card removed → brand decides
            }
        }

        return $n;
    }

    /** Nudge creators once to add views/likes for bookings finished N days ago. */
    public function remindResults(): int
    {
        $days = max(1, (int) setting('addons.report_reminder_days', 3));
        $n = 0;
        \App\Models\Booking::with('influencer')->where('state', 'completed')->whereBetween('completed_at', [now()->subDays($days + 1), now()->subDays($days)])
            ->whereDoesntHave('metrics')->limit(500)->get()->each(function ($b) use (&$n) {
                if ($b->influencer && \Illuminate\Support\Facades\Cache::add('report.remind.'.$b->id, 1, 86400 * 30)) {
                    app(\App\Domain\Notify\Notifier::class)->send($b->influencer, 'report.request', ['title' => $b->title ?: $b->public_id, 'url' => route('creator.bookings.show', $b)]);
                    $n++;
                }
            });

        return $n;
    }
}
