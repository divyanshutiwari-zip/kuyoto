<?php

namespace App\Http\Controllers\Brand;

use App\Domain\Ledger\Ledger;
use App\Domain\Ledger\Wallets;
use App\Domain\Notify\Notifier;
use App\Domain\Pricing\Pricing;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\GiftCard;
use App\Models\Influencer;
use App\Models\LinkConversion;
use App\Models\RateCard;
use App\Models\Retainer;
use App\Models\TrackedLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

/** Brand money add-ons: gift cards, monthly packages (retainers), tracked sales links. */
class MoneyController extends Controller
{
    // ---------- Gift cards ----------
    public function giftCards(Request $r, Wallets $wallets)
    {
        $u = $r->user('web');

        return Inertia::render('App/Brand/GiftCards', ['balance' => (int) $wallets->for($u)->balance,
            'bought' => GiftCard::where('purchaser_id', $u->id)->latest()->limit(50)->get()->map(fn ($g) => ['code' => $g->code, 'amount' => (int) $g->amount, 'to' => $g->recipient_email, 'used' => (bool) $g->redeemed_at, 'at' => $g->created_at?->toFormattedDateString()]),
            'presets' => [50000, 100000, 250000, 500000]]);
    }

    public function buyGiftCard(Request $r, Wallets $wallets, Notifier $notify)
    {
        $u = $r->user('web');
        $d = $r->validate(['amount' => 'required|numeric|min:100|max:100000', 'recipient_email' => 'nullable|email:rfc|max:190', 'message' => 'nullable|string|max:255']);
        $amt = (int) round($d['amount'] * 100);
        $card = DB::transaction(function () use ($u, $d, $amt, $wallets) {
            try {
                $wallets->debit($u, $amt, 'gift_card_purchase');
            } catch (\Throwable) {
                abort(422, __('ui.wallet.insufficient'));
            }
            app(Ledger::class)->post([['brand_wallet', $amt, 0], ['gift_card_liability', 0, $amt]], $u, 'gift card bought');

            return GiftCard::create(['code' => self::code(), 'amount' => $amt, 'purchaser_id' => $u->id, 'recipient_email' => $d['recipient_email'] ?? null, 'message' => isset($d['message']) ? strip_tags($d['message']) : null,
                'expires_at' => now()->addYear(), 'is_active' => true]);
        });
        if ($card->recipient_email) {
            rescue(fn () => \Illuminate\Support\Facades\Mail::raw(__('ui.giftcard.mail', ['amount' => rupees($amt), 'from' => $u->business_name ?: $u->name, 'code' => $card->code, 'message' => (string) $card->message, 'url' => route('register')]),
                fn ($m) => $m->to($card->recipient_email)->subject(__('ui.giftcard.subject', ['site' => setting('site.name', 'Kuyoto')]))), null, false);
        }

        return $this->ok(__('ui.giftcard.bought'), ['code' => $card->code]);
    }

    public static function code(): string
    {
        do {
            $c = 'KY-'.strtoupper(Str::random(4)).'-'.strtoupper(Str::random(4)).'-'.strtoupper(Str::random(4));
        } while (GiftCard::where('code', $c)->exists());

        return $c;
    }

    public function redeemGiftCard(Request $r, Wallets $wallets)
    {
        $u = $r->user('web');
        $code = strtoupper(trim((string) $r->validate(['code' => 'required|string|max:24'])['code']));

        return DB::transaction(function () use ($u, $code, $wallets) {
            $g = GiftCard::where('code', $code)->lockForUpdate()->first();
            if (! $g || ! $g->is_active || $g->redeemed_at || ($g->expires_at && $g->expires_at->isPast())) {
                return $this->fail(__('ui.giftcard.invalid'));
            }
            $g->forceFill(['redeemer_type' => $u->getMorphClass(), 'redeemer_id' => $u->id, 'redeemed_at' => now()])->save();
            $wallets->credit($u, (int) $g->amount, 'gift_card', $g);
            // Bought cards release the liability; cards issued free by the admin are a marketing cost.
            app(Ledger::class)->post([[$g->purchaser_id ? 'gift_card_liability' : 'marketing_expense', (int) $g->amount, 0], ['brand_wallet', 0, (int) $g->amount]], $g, 'gift card redeemed');

            return $this->ok(__('ui.giftcard.redeemed', ['amount' => rupees((int) $g->amount)]));
        });
    }

    // ---------- Monthly packages ----------
    public function retainers(Request $r, Pricing $pricing)
    {
        $u = $r->user('web');

        return Inertia::render('App/Brand/Retainers', ['items' => Retainer::with(['influencer:id,name,username,face_photo_path', 'rateCard'])->where('user_id', $u->id)->latest()->get()->map(fn ($x) => [
            'id' => $x->public_id, 'creator' => ['name' => $x->influencer?->name, 'username' => $x->influencer?->username, 'avatar' => $x->influencer?->facePhotoUrl()], 'package' => $x->rateCard?->title ?: __('ui.deliverable.'.($x->rateCard?->deliverable ?? 'post')),
            'price' => $x->rateCard && $x->influencer ? $pricing->display($x->influencer, (int) $x->rateCard->rate) : 0, 'status' => $x->status, 'done' => $x->months_done, 'total' => $x->months_total, 'next' => $x->status === 'active' ? $x->next_run_at?->toFormattedDateString() : null])]);
    }

    public function startRetainer(Request $r)
    {
        $u = $r->user('web');
        $d = $r->validate(['creator' => 'required|string', 'rate_card_id' => 'required|integer', 'brief' => 'required|string|min:10|max:5000', 'months' => 'nullable|integer|min:2|max:24']);
        $c = Influencer::where('username', $d['creator'])->orWhere('public_id', $d['creator'])->firstOrFail();
        $card = RateCard::where('influencer_id', $c->id)->where('is_active', true)->where('billing', 'monthly')->findOrFail($d['rate_card_id']);
        $x = Retainer::create(['user_id' => $u->id, 'influencer_id' => $c->id, 'rate_card_id' => $card->id, 'brief' => strip_tags($d['brief']), 'status' => 'active', 'months_total' => $d['months'] ?? null, 'next_run_at' => now()]);
        app(\App\Domain\Growth\Perks::class)->runRetainers();
        abort_if($x->fresh()->status !== 'active', 422, __('ui.booking.creator_unavailable'));

        return redirect()->route('brand.retainers')->with('success', __('ui.retainer.started'));
    }

    public function retainerStatus(Request $r, Retainer $retainer)
    {
        $this->own($retainer->user_id === $r->user('web')->id);
        $to = $r->validate(['status' => 'required|in:active,paused,cancelled'])['status'];
        abort_if($retainer->status === 'cancelled' || $retainer->status === 'finished', 422);
        $retainer->update(['status' => $to, 'next_run_at' => $to === 'active' && $retainer->next_run_at->isPast() ? now()->addDay() : $retainer->next_run_at]);

        return $this->ok(__('ui.common.saved'));
    }

    // ---------- Tracked sales links ----------
    public function links(Request $r)
    {
        $u = $r->user('web');
        $rows = TrackedLink::with(['influencer:id,name,username,face_photo_path'])->withCount('conversions')->withSum('conversions as sales', 'amount')
            ->withSum(['conversions as due' => fn ($q) => $q->where('status', 'due')], 'commission')->where('user_id', $u->id)->latest()->get();

        return Inertia::render('App/TrackedLinks', ['area' => 'brand', 'links' => $rows->map(fn ($l) => self::linkRow($l) + ['postback' => route('track.sale', $l->code).'?key='.$l->secret.'&amount=AMOUNT&order=ORDER_ID']),
            'creators' => Booking::with('influencer:id,name,username')->where('user_id', $u->id)->whereNotNull('paid_at')->latest()->limit(100)->get()->unique('influencer_id')->map(fn ($b) => ['value' => $b->influencer?->username, 'label' => $b->influencer?->name])->filter(fn ($x) => $x['value'])->values(),
            'default_percent' => (float) setting('addons.tracked_commission_percent', 5)]);
    }

    public static function linkRow(TrackedLink $l): array
    {
        return ['id' => $l->id, 'url' => route('track.go', $l->code), 'target' => $l->target_url, 'percent' => (float) $l->commission_percent, 'clicks' => (int) $l->clicks, 'orders' => (int) $l->conversions_count,
            'sales' => (int) $l->sales, 'due' => (int) $l->due, 'active' => (bool) $l->is_active, 'creator' => ['name' => $l->influencer?->name, 'username' => $l->influencer?->username, 'avatar' => $l->influencer?->facePhotoUrl()]];
    }

    public function createLink(Request $r)
    {
        $u = $r->user('web');
        $d = $r->validate(['creator' => 'required|string', 'target_url' => 'required|url|starts_with:https://,http://|max:255', 'commission_percent' => 'required|numeric|min:0|max:50']);
        $c = Influencer::where('username', $d['creator'])->firstOrFail();
        abort_unless(Booking::where('user_id', $u->id)->where('influencer_id', $c->id)->whereNotNull('paid_at')->exists(), 422, __('ui.tracked.need_booking'));
        TrackedLink::create(['code' => Str::lower(Str::random(8)), 'influencer_id' => $c->id, 'user_id' => $u->id, 'target_url' => $d['target_url'], 'commission_percent' => $d['commission_percent'], 'secret' => Str::random(32)]);

        return $this->ok(__('ui.tracked.created'));
    }

    /** Pay all due commission on a link from the brand wallet to the creator wallet. */
    public function payLink(Request $r, int $link, Wallets $wallets)
    {
        $u = $r->user('web');
        $l = TrackedLink::where('user_id', $u->id)->findOrFail($link);

        return DB::transaction(function () use ($u, $l, $wallets) {
            $due = LinkConversion::where('tracked_link_id', $l->id)->where('status', 'due')->lockForUpdate()->get();
            $amt = (int) $due->sum('commission');
            if ($amt <= 0) {
                return $this->fail(__('ui.tracked.nothing_due'));
            }
            try {
                $wallets->debit($u, $amt, 'sales_commission', $l);
            } catch (\Throwable) {
                return $this->fail(__('ui.wallet.insufficient'));
            }
            $wallets->credit($l->influencer, $amt, 'sales_commission', $l);
            app(Ledger::class)->post([['brand_wallet', $amt, 0], ['creator_wallet', 0, $amt]], $l, 'sales commission '.$l->code);
            LinkConversion::whereIn('id', $due->pluck('id'))->update(['status' => 'paid']);
            app(Notifier::class)->send($l->influencer, 'tracked.paid', ['amount' => rupees($amt), 'brand' => $u->business_name ?: $u->name, 'url' => route('creator.earnings')]);

            return $this->ok(__('ui.tracked.paid', ['amount' => rupees($amt)]));
        });
    }

    public function toggleLink(Request $r, int $link)
    {
        $l = TrackedLink::where('user_id', $r->user('web')->id)->findOrFail($link);
        $l->update(['is_active' => ! $l->is_active]);

        return $this->ok(__('ui.common.saved'));
    }
}
