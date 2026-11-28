<?php

namespace App\Domain\Growth;

use App\Models\SocialAccount;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Keeps follower counts fresh without the creator typing them.
 *   YouTube   — public Data API, needs only YOUTUBE_API_KEY.
 *   Instagram — Graph API "business discovery": needs INSTAGRAM_TOKEN + INSTAGRAM_USER_ID of YOUR business account;
 *               works only for creator/business Instagram profiles. Without keys the count stays as typed.
 */
class SocialStats
{
    public function sync(SocialAccount $a): ?int
    {
        try {
            $n = match ($a->platform) {
                'youtube' => $this->youtube($a),
                'instagram' => $this->instagram($a),
                default => null,
            };
        } catch (Throwable $e) {
            Log::warning("Social sync {$a->platform}/{$a->handle}: ".$e->getMessage());
            $n = null;
        }
        if ($n !== null) {
            $a->forceFill(['followers_count' => $n, 'last_synced_at' => now()])->save();
            $c = $a->influencer;
            $c?->forceFill(['followers_count' => (int) $c->socialAccounts()->sum('followers_count')])->saveQuietly();
        }

        return $n;
    }

    /** @return array{0:int,1:int} [checked, updated] */
    public function syncAll(int $limit = 300): array
    {
        $done = $ok = 0;
        SocialAccount::whereIn('platform', $this->platforms())->where(fn ($q) => $q->whereNull('last_synced_at')->orWhere('last_synced_at', '<', now()->subDays(max(1, (int) setting('addons.social_sync_days', 7)))))
            ->orderBy('last_synced_at')->limit($limit)->get()->each(function ($a) use (&$done, &$ok) {
                $done++;
                $ok += $this->sync($a) !== null ? 1 : 0;
            });

        return [$done, $ok];
    }

    public function platforms(): array
    {
        return array_values(array_filter([config('services.youtube.key') ? 'youtube' : null, config('services.instagram.token') && config('services.instagram.user_id') ? 'instagram' : null]));
    }

    private function youtube(SocialAccount $a): ?int
    {
        if (! ($key = config('services.youtube.key'))) {
            return null;
        }
        $handle = ltrim((string) $a->handle, '@');
        $q = str_starts_with($handle, 'UC') && strlen($handle) === 24 ? ['id' => $handle] : ['forHandle' => '@'.$handle];
        $res = Http::timeout(10)->get('https://www.googleapis.com/youtube/v3/channels', $q + ['part' => 'statistics', 'key' => $key]);
        $n = $res->json('items.0.statistics.subscriberCount');

        return $res->successful() && $n !== null ? (int) $n : null;
    }

    private function instagram(SocialAccount $a): ?int
    {
        if (! ($token = config('services.instagram.token')) || ! ($me = config('services.instagram.user_id'))) {
            return null;
        }
        $handle = preg_replace('/[^A-Za-z0-9._]/', '', (string) $a->handle);
        $res = Http::timeout(10)->get("https://graph.facebook.com/v20.0/{$me}", ['fields' => "business_discovery.username({$handle}){followers_count}", 'access_token' => $token]);
        $n = $res->json('business_discovery.followers_count');

        return $res->successful() && $n !== null ? (int) $n : null;
    }
}
