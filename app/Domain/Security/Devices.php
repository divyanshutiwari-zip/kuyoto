<?php

namespace App\Domain\Security;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Which accounts are used from the same phone/PC (anonymous cookie id + IP). Feeds fake-account & self-booking checks. */
class Devices
{
    public function hash(Request $r): ?string
    {
        $id = (string) $r->cookie('kuyoto_did', '');

        return strlen($id) >= 16 ? hash('sha256', $id) : null;
    }

    public function link(Request $r, object $who): void
    {
        $h = $this->hash($r);
        if (! $h) {
            return;
        }
        rescue(function () use ($r, $who, $h) {
            $q = DB::table('device_links')->where(['device_hash' => $h, 'actor_type' => $who->getMorphClass(), 'actor_id' => $who->getKey()]);
            $q->exists()
                ? $q->update(['ip' => $r->ip(), 'hits' => DB::raw('hits + 1'), 'updated_at' => now()])
                : DB::table('device_links')->insert(['device_hash' => $h, 'actor_type' => $who->getMorphClass(), 'actor_id' => $who->getKey(), 'ip' => $r->ip(),
                    'ua' => mb_substr((string) $r->userAgent(), 0, 160), 'created_at' => now(), 'updated_at' => now()]);
        }, null, false);
    }

    /** Do these two accounts share a device (ever) or an IP (last 7 days)? */
    public function shared(object $a, object $b): array
    {
        $da = DB::table('device_links')->where('actor_type', $a->getMorphClass())->where('actor_id', $a->getKey());
        $db = DB::table('device_links')->where('actor_type', $b->getMorphClass())->where('actor_id', $b->getKey());
        $device = (clone $da)->whereIn('device_hash', (clone $db)->select('device_hash'))->exists();
        $ip = (clone $da)->where('updated_at', '>=', now()->subDays(7))->whereNotNull('ip')
            ->whereIn('ip', (clone $db)->where('updated_at', '>=', now()->subDays(7))->select('ip'))->exists();

        return ['device' => $device, 'ip' => $ip];
    }

    /** How many different accounts of this type used this device. */
    public function accountsOnDevice(Request $r, string $type): int
    {
        $h = $this->hash($r);

        return $h ? DB::table('device_links')->where('device_hash', $h)->where('actor_type', $type)->count() : 0;
    }
}
