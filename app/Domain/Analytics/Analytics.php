<?php

namespace App\Domain\Analytics;

use App\Models\AnalyticsEvent;
use App\Models\Booking;
use App\Models\Influencer;
use App\Models\LedgerEntry;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Product analytics events (from day one) + business KPIs that reconcile with the ledger. */
class Analytics
{
    /** High-volume events are buffered in cache and written in one bulk insert per minute (scheduler) — no DB write per page view. */
    public const BUFFERED = ['profile.view', 'directory.search', 'page.view', 'ad.impression'];

    private const BUF = 'analytics.buffer';

    public function track(string $name, ?object $actor = null, array $props = []): void
    {
        try {
            $row = ['name' => $name, 'actor_type' => $actor ? strtolower(class_basename($actor)) : null, 'actor_id' => $actor?->getKey(),
                'session_hash' => request()?->hasSession() ? hash('sha256', request()->session()->getId()) : null, 'props' => $props];
            if (in_array($name, self::BUFFERED, true) && setting('performance.buffer_analytics', true) && ! app()->runningUnitTests()) {
                $buf = Cache::get(self::BUF, []);
                $buf[] = $row + ['created_at' => now()->toDateTimeString()];
                Cache::put(self::BUF, $buf, now()->addMinutes(30));
                if (count($buf) >= 200) {
                    $this->flushBuffer();
                }

                return;
            }
            AnalyticsEvent::create($row);
        } catch (\Throwable) {
        }
    }

    public function flushBuffer(): int
    {
        $buf = Cache::pull(self::BUF, []);
        if (! $buf) {
            return 0;
        }
        foreach (array_chunk($buf, 200) as $chunk) {
            AnalyticsEvent::insert(array_map(fn ($r) => ['name' => $r['name'], 'actor_type' => $r['actor_type'], 'actor_id' => $r['actor_id'], 'session_hash' => $r['session_hash'],
                'props' => json_encode($r['props'], JSON_UNESCAPED_UNICODE), 'created_at' => $r['created_at']], $chunk));
        }

        return count($buf);
    }

    public function kpis(\Carbon\Carbon $from, \Carbon\Carbon $to): array
    {
        return Cache::remember('kpi.'.$from->toDateString().$to->toDateString(), 300, function () use ($from, $to) {
            $paid = Booking::whereBetween('paid_at', [$from, $to]);
            $gmv = (int) DB::table('booking_financials')->join('bookings', 'bookings.id', '=', 'booking_financials.booking_id')->whereBetween('bookings.paid_at', [$from, $to])->sum('brand_pays_total');
            $rev = (int) LedgerEntry::whereIn('account', ['platform_revenue', 'ads_revenue', 'subscription_revenue', 'content_revenue'])->whereBetween('created_at', [$from, $to])->selectRaw('COALESCE(SUM(credit - debit),0) v')->value('v');
            $refunds = (int) DB::table('refunds')->whereBetween('created_at', [$from, $to])->sum('amount');
            $requests = Booking::whereBetween('created_at', [$from, $to])->count();

            return [
                'gmv' => $gmv, 'revenue' => $rev, 'take_rate' => $gmv ? round($rev / $gmv * 100, 2) : 0,
                'bookings_paid' => (clone $paid)->count(), 'booking_requests' => $requests,
                'conversion' => $requests ? round((clone $paid)->count() / $requests * 100, 1) : 0,
                'refund_rate' => $gmv ? round($refunds / $gmv * 100, 2) : 0,
                'new_brands' => User::whereBetween('created_at', [$from, $to])->count(),
                'new_creators' => Influencer::whereBetween('created_at', [$from, $to])->count(),
                'active_brands' => User::where('last_active_at', '>=', now()->subDays(30))->count(),
                'active_creators' => Influencer::where('last_active_at', '>=', now()->subDays(30))->count(),
                'dau' => User::where('last_active_at', '>=', now()->subDay())->count() + Influencer::where('last_active_at', '>=', now()->subDay())->count(),
                'mau' => User::where('last_active_at', '>=', now()->subDays(30))->count() + Influencer::where('last_active_at', '>=', now()->subDays(30))->count(),
                'failed_payments' => Payment::where('status', 'failed')->whereBetween('created_at', [$from, $to])->count(),
                'repeat_rate' => $this->repeatRate(),
            ];
        });
    }

    public function repeatRate(): float
    {
        $brands = Booking::where('state', 'completed')->distinct('user_id')->count('user_id');
        $repeat = Booking::where('state', 'completed')->select('user_id')->groupBy('user_id')->havingRaw('COUNT(*) > 1')->get()->count();

        return $brands ? round($repeat / $brands * 100, 1) : 0;
    }

    public function series(string $metric, int $days = 30): array
    {
        $from = now()->subDays($days - 1)->startOfDay();
        $rows = match ($metric) {
            'gmv' => DB::table('booking_financials')->join('bookings', 'bookings.id', '=', 'booking_financials.booking_id')->where('bookings.paid_at', '>=', $from)
                ->selectRaw('DATE(bookings.paid_at) d, SUM(brand_pays_total) v')->groupBy('d')->pluck('v', 'd'),
            'signups' => User::where('created_at', '>=', $from)->selectRaw('DATE(created_at) d, COUNT(*) v')->groupBy('d')->pluck('v', 'd'),
            'creators' => Influencer::where('created_at', '>=', $from)->selectRaw('DATE(created_at) d, COUNT(*) v')->groupBy('d')->pluck('v', 'd'),
            'bookings' => Booking::where('created_at', '>=', $from)->selectRaw('DATE(created_at) d, COUNT(*) v')->groupBy('d')->pluck('v', 'd'),
            'revenue' => LedgerEntry::whereIn('account', ['platform_revenue', 'ads_revenue', 'subscription_revenue', 'content_revenue'])->where('created_at', '>=', $from)
                ->selectRaw('DATE(created_at) d, SUM(credit - debit) v')->groupBy('d')->pluck('v', 'd'),
            default => collect(),
        };
        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $d = $from->copy()->addDays($i)->toDateString();
            $out[] = ['d' => $d, 'v' => (int) ($rows[$d] ?? 0)];
        }

        return $out;
    }

    public function cityHeat(int $limit = 20): array
    {
        return DB::table('bookings')->join('influencers', 'influencers.id', '=', 'bookings.influencer_id')->join('locations', 'locations.id', '=', 'influencers.city_id')
            ->join('booking_financials', 'booking_financials.booking_id', '=', 'bookings.id')->whereNotNull('bookings.paid_at')
            ->selectRaw('locations.name city, locations.lat, locations.lng, COUNT(*) bookings, SUM(booking_financials.brand_pays_total) gmv')
            ->groupBy('locations.id', 'locations.name', 'locations.lat', 'locations.lng')->orderByDesc('gmv')->limit($limit)->get()->toArray();
    }

    public function topEarners(int $limit = 10): array
    {
        return DB::table('wallet_transactions')->join('wallets', 'wallets.id', '=', 'wallet_transactions.wallet_id')->where('wallets.owner_type', (new Influencer)->getMorphClass())
            ->where('wallet_transactions.reason', 'earning_released')->join('influencers', 'influencers.id', '=', 'wallets.owner_id')
            ->selectRaw('influencers.name, influencers.username, SUM(wallet_transactions.amount) earned')->groupBy('influencers.id', 'influencers.name', 'influencers.username')->orderByDesc('earned')->limit($limit)->get()->toArray();
    }

    public function categoryRevenue(): array
    {
        return DB::table('bookings')->join('category_influencer', function ($j) {
            $j->on('category_influencer.influencer_id', '=', 'bookings.influencer_id')->where('category_influencer.is_primary', true);
        })->join('categories', 'categories.id', '=', 'category_influencer.category_id')->join('booking_financials', 'booking_financials.booking_id', '=', 'bookings.id')
            ->whereNotNull('bookings.paid_at')->selectRaw('categories.name, SUM(booking_financials.platform_revenue) revenue, COUNT(*) bookings')->groupBy('categories.id', 'categories.name')->orderByDesc('revenue')->get()->toArray();
    }
}
