<?php

namespace App\Domain\Verification\Kyc;

use App\Domain\Verification\Approver;
use App\Models\Verification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Instant PAN check. Provider is chosen in Superadmin → Settings → Add-on features:
 *   manual — a person reviews every document (default)
 *   fake   — test only: PAN whose 4th letter is P and a name present passes (never works in production)
 *   api    — any PAN-verification vendor (Setu, Signzy, Karza, a DigiLocker partner…): KYC_API_URL + KYC_API_KEY in .env
 * A failed or unavailable check never rejects anyone — it falls back to manual review.
 */
class KycManager
{
    public function provider(): string
    {
        $p = (string) setting('addons.kyc_provider', 'manual');

        return $p === 'fake' && app()->environment('production') ? 'manual' : $p;
    }

    public function run(Verification $v): ?bool
    {
        if ($v->type !== 'kyc' || ! feature('kyc_auto')) {
            return null;
        }
        try {
            $ok = match ($this->provider()) {
                'fake' => $this->fake($v),
                'api' => $this->api($v),
                default => null,
            };
        } catch (Throwable $e) {
            Log::warning('KYC provider failed: '.$e->getMessage());
            $ok = null;
        }
        if ($ok === true) {
            app(Approver::class)->decide($v, 'approved', 'Auto-verified');
        }

        return $ok;
    }

    private function fake(Verification $v): ?bool
    {
        $pan = (string) ($v->data['pan'] ?? '');

        return strlen($pan) === 10 && $pan[3] === 'P' && ! empty($v->data['name']) ? true : null;
    }

    private function api(Verification $v): ?bool
    {
        if (! config('services.kyc.url') || ! config('services.kyc.key')) {
            return null;
        }
        $res = Http::withToken(config('services.kyc.key'))->timeout(12)->acceptJson()->post(config('services.kyc.url'), ['pan' => $v->data['pan'] ?? '', 'name' => $v->data['name'] ?? '']);
        if (! $res->successful()) {
            return null;
        }

        return ($res->json('valid') === true && $res->json('name_match') !== false) ? true : null;
    }
}
