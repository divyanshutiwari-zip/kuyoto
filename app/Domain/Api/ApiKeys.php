<?php

namespace App\Domain\Api;

use App\Models\ApiKey;
use App\Models\Webhook;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Public REST API keys (hashed at rest) + outgoing signed webhooks. */
class ApiKeys
{
    /** @return array{0: ApiKey, 1: string} plain key shown once */
    public function issue(string $name, array $abilities, ?object $by = null): array
    {
        $plain = 'ky_'.Str::random(40);
        $k = ApiKey::create(['name' => $name, 'key_hash' => hash('sha256', $plain), 'last_four' => substr($plain, -4), 'abilities' => $abilities, 'created_by' => $by?->getKey()]);

        return [$k, $plain];
    }

    public function find(?string $plain): ?ApiKey
    {
        return $plain ? ApiKey::where('key_hash', hash('sha256', $plain))->whereNull('revoked_at')->first() : null;
    }

    public function dispatch(string $event, array $payload): void
    {
        if (! feature('api_access')) {
            return;
        }
        Webhook::where('is_active', true)->get()->filter(fn ($w) => in_array($event, $w->events ?? [], true) || in_array('*', $w->events ?? [], true))->each(function (Webhook $w) use ($event, $payload) {
            dispatch(function () use ($w, $event, $payload) {
                $body = json_encode(['event' => $event, 'data' => $payload, 'sent_at' => now()->toIso8601String()]);
                $d = $w->deliveries()->create(['event' => $event, 'payload' => json_decode($body, true), 'attempts' => 1]);
                try {
                    $r = Http::timeout(10)->withHeaders(['X-Kuyoto-Signature' => hash_hmac('sha256', $body, (string) $w->secret), 'Content-Type' => 'application/json'])->withBody($body, 'application/json')->post($w->url);
                    $d->update(['status_code' => $r->status(), 'delivered_at' => $r->successful() ? now() : null]);
                } catch (\Throwable) {
                    $d->update(['status_code' => 0]);
                }
            })->afterResponse();
        });
    }
}
