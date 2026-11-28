<?php

namespace App\Domain\Growth;

use App\Domain\Notify\Notifier;
use App\Models\Campaign;
use App\Models\Influencer;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Interest-based notifications, the "big app" way: relevant, rare and switch-off-able.
 *  - A new creator goes live → brands who browse/book that niche (in that city) hear about it.
 *  - A brand opens a campaign → creators of that niche in that city hear about it.
 * Each person gets at most one such alert per `growth.interest_alert_hours` (default 20 h),
 * and nobody who switched "Suggestions for me" off.
 */
class InterestAlerts
{
    public function __construct(private readonly Interests $interests, private readonly Notifier $notifier) {}

    /** Call when a creator becomes bookable (photo + package). Runs once per creator. */
    public function creatorLive(Influencer $c): int
    {
        if (! setting('growth.interest_alerts', true) || $c->interest_alert_at || ! $c->isActive() || ! $c->face_photo_path || ! Cache::add('ia.creator.'.$c->id, 1, 3600)) {
            return 0;
        }
        $c->forceFill(['interest_alert_at' => now()])->saveQuietly();
        $cats = $c->categories()->pluck('categories.id')->all();
        if (! $cats) {
            return 0;
        }
        $sent = 0;
        $max = (int) setting('growth.interest_alert_batch', 300);
        User::query()->where('status', 'active')->where('last_active_at', '>=', now()->subDays(45))
            ->where(fn ($q) => $q->whereNull('interest_alert_at')->orWhere('interest_alert_at', '<', now()->subHours((int) setting('growth.interest_alert_hours', 20))))
            ->orderByDesc('last_active_at')->limit($max * 3)->get()
            ->each(function (User $u) use ($c, $cats, &$sent, $max) {
                if ($sent >= $max || ($u->dashboard_prefs['notify']['interest'] ?? true) === false) {
                    return;
                }
                $likes = array_intersect($this->interests->top($u, 'cat', 4), $cats) || in_array($u->category_id, $cats, true);
                $near = $u->city_id === $c->city_id || in_array($c->city_id, $this->interests->top($u, 'city', 3), true);
                if ($likes && $near) {
                    $u->forceFill(['interest_alert_at' => now()])->saveQuietly();
                    $this->notifier->send($u, 'interest.new_creator', ['name' => $c->name, 'city' => $c->city?->label(), 'category' => $c->categories()->first()?->label(), 'url' => url('/@'.$c->username)]);
                    $sent++;
                }
            });

        return $sent;
    }

    /** Call when an open campaign goes live. */
    public function campaignLive(Campaign $camp): int
    {
        if (! setting('growth.interest_alerts', true) || $camp->type !== 'open' || ! Cache::add('ia.camp.'.$camp->id, 1, 86400 * 30)) {
            return 0;
        }
        $sent = 0;
        $max = (int) setting('growth.interest_alert_batch', 300);
        $q = Influencer::public()->where(fn ($q) => $q->whereNull('interest_alert_at')->orWhere('interest_alert_at', '<', now()->subHours((int) setting('growth.interest_alert_hours', 20))));
        if ($camp->category_id) {
            $q->whereHas('categories', fn ($w) => $w->where('categories.id', $camp->category_id));
        }
        if ($camp->city_id) {
            $q->where(fn ($w) => $w->where('city_id', $camp->city_id)->orWhereHas('workCities', fn ($x) => $x->where('locations.id', $camp->city_id)));
        }
        $brand = $camp->user?->business_name ?: $camp->user?->name;
        foreach ($q->orderByDesc('last_active_at')->limit($max)->get() as $c) {
            if (($c->dashboard_prefs['notify']['interest'] ?? true) === false) {
                continue;
            }
            $c->forceFill(['interest_alert_at' => now()])->saveQuietly();
            $this->notifier->send($c, 'interest.new_campaign', ['brand' => $brand, 'title' => $camp->title, 'url' => route('creator.campaigns.show', $camp)]);
            $sent++;
        }

        return $sent;
    }
}
