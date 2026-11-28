<?php

namespace App\Domain\Verification;

use App\Domain\Audit\Audit;
use App\Domain\Notify\Notifier;
use App\Domain\Trust\TrustScore;
use App\Models\Influencer;
use App\Models\Verification;

/** Applies a verification decision (by an admin, or automatically by a KYC provider). */
class Approver
{
    public function decide(Verification $v, string $decision, ?string $note = null, ?int $adminId = null): void
    {
        $v->update(['status' => $decision, 'note' => $note, 'reviewed_by' => $adminId, 'reviewed_at' => now()]);
        $who = $v->verifiable;
        if ($who instanceof Influencer && $decision === 'approved') {
            if ($v->type === 'social') {
                $who->socialAccounts()->whereNull('verified_at')->update(['verified_at' => now()]);
            }
            $need = (array) setting('trust.verified_badge_requires', ['social', 'kyc']);
            if (in_array($v->type, $need, true) && ! array_diff($need, $who->verificationsList()->where('status', 'approved')->pluck('type')->all())) {
                $who->update(['is_verified' => true, 'verified_at' => now()]);
            }
            app(TrustScore::class)->recompute($who);
        }
        if ($who) {
            app(Notifier::class)->send($who, 'verification.'.$decision, ['type' => $v->type, 'note' => $note ?? '']);
        }
        app(Audit::class)->log('verification.'.$decision.($adminId ? '' : '.auto'), $v);
    }
}
