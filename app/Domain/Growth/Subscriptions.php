<?php

namespace App\Domain\Growth;

use App\Domain\Ledger\Ledger;
use App\Domain\Notify\Notifier;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Subscriptions
{
    public function startTrial(Model $who, Plan $plan): Subscription
    {
        return Subscription::create(['subscriber_type' => $who->getMorphClass(), 'subscriber_id' => $who->getKey(), 'plan_id' => $plan->id, 'status' => 'trial',
            'starts_at' => now(), 'trial_ends_at' => now()->addDays($plan->trial_days), 'ends_at' => now()->addDays($plan->trial_days)]);
    }

    public function pending(Model $who, Plan $plan): Subscription
    {
        return Subscription::create(['subscriber_type' => $who->getMorphClass(), 'subscriber_id' => $who->getKey(), 'plan_id' => $plan->id, 'status' => 'past_due', 'starts_at' => now()]);
    }

    public function markPaid(Subscription $s, Payment $p, string $source): void
    {
        app(Ledger::class)->post([[$source, $p->amount, 0], ['subscription_revenue', 0, $p->amount]], $p, 'subscription '.$s->plan->slug);
        Subscription::where('subscriber_type', $s->subscriber_type)->where('subscriber_id', $s->subscriber_id)->where('id', '!=', $s->id)->whereIn('status', ['trial', 'active'])->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        $ends = match ($s->plan->interval) { 'year' => now()->addYear(), 'lifetime' => null, default => now()->addMonth() };
        $s->update(['status' => 'active', 'starts_at' => now(), 'ends_at' => $ends, 'payment_id' => $p->id]);
        Cache::forget('plan.'.$s->plan_id);
        app(Notifier::class)->send($s->subscriber, 'plan.activated', ['plan' => $s->plan->t('name'), 'url' => '/']);
    }

    public function expire(): int
    {
        return Subscription::whereIn('status', ['trial', 'active'])->whereNotNull('ends_at')->where('ends_at', '<', now())->update(['status' => 'expired']);
    }
}
