<?php

namespace App\Http\Controllers\Shared;

use App\Domain\Growth\Coupons;
use App\Domain\Growth\Subscriptions;
use App\Domain\Payments\PaymentService;
use App\Domain\Settings\Entitlements;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PlanController extends Controller
{
    use ResolvesActor;

    public function show(Request $r, Entitlements $ent)
    {
        $me = $this->actor($r);
        $aud = $this->area($r);
        $current = $ent->plan($me);
        $sub = Subscription::where('subscriber_type', $me->getMorphClass())->where('subscriber_id', $me->id)->whereIn('status', ['trial', 'active'])->latest('starts_at')->first();
        $catalog = config('entitlements.'.$aud, []);

        return Inertia::render('App/Plan', [
            'plans' => Plan::with('entitlements')->where('audience', $aud)->where('is_active', true)->orderBy('sort')->get()->map(fn ($p) => [
                'id' => $p->id, 'slug' => $p->slug, 'name' => $p->t('name'), 'description' => $p->t('description'), 'price' => $p->price, 'interval' => $p->interval, 'trial_days' => $p->trial_days, 'badge' => $p->badge,
                'features' => $p->entitlements->filter(fn ($e) => isset($catalog[$e->key]) && $e->value !== '0' && $e->value !== 'false')->map(fn ($e) => ['label' => $catalog[$e->key][0], 'value' => $catalog[$e->key][1] === 'bool' ? null : ($e->value === '-1' ? __('ui.plan.unlimited') : $e->value)])->values(),
                'current' => $current?->id === $p->id]),
            'subscription' => $sub ? ['status' => $sub->status, 'ends' => $sub->ends_at?->toDateString(), 'trial_ends' => $sub->trial_ends_at?->toDateString()] : null,
            'trialUsed' => Subscription::where('subscriber_type', $me->getMorphClass())->where('subscriber_id', $me->id)->where('status', '!=', 'past_due')->exists(),
            'area' => $aud,
        ]);
    }

    public function subscribe(Request $r, Plan $plan, Subscriptions $subs, PaymentService $payments, Coupons $coupons)
    {
        $me = $this->actor($r);
        abort_unless($plan->is_active && $plan->audience === $this->area($r), 404);
        $hasHistory = Subscription::where('subscriber_type', $me->getMorphClass())->where('subscriber_id', $me->id)->where('status', '!=', 'past_due')->exists();
        if ($plan->trial_days > 0 && ! $hasHistory && $r->boolean('trial')) {
            $subs->startTrial($me, $plan);

            return $this->ok(__('ui.plan.trial_started', ['days' => $plan->trial_days]));
        }
        if ($plan->price === 0) {
            Subscription::where('subscriber_type', $me->getMorphClass())->where('subscriber_id', $me->id)->whereIn('status', ['trial', 'active'])->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            Subscription::create(['subscriber_type' => $me->getMorphClass(), 'subscriber_id' => $me->id, 'plan_id' => $plan->id, 'status' => 'active', 'starts_at' => now()]);

            return $this->ok(__('ui.plan.switched'));
        }
        $amount = $plan->price;
        if ($code = $r->input('coupon')) {
            [, $discount] = $coupons->quote($code, $me, 'plan', $amount);
            $amount = max(0, $amount - (int) $discount);
        }
        $s = $subs->pending($me, $plan);

        return response()->json($payments->start($s, $me, $amount));
    }
}
