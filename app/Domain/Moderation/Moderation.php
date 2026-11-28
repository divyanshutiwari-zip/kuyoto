<?php

namespace App\Domain\Moderation;

use App\Domain\Audit\Audit;
use App\Domain\Notify\Notifier;
use App\Models\Influencer;
use App\Models\Strike;

/** Applies contact-bypass rules to creator content (bio, captions, chat, OCR) and runs the strike ladder. */
class Moderation
{
    public function scanner(): ContactScanner
    {
        return new ContactScanner((array) setting('trust.blocked_phrases', []));
    }

    public function findings(string $text): array
    {
        return feature('auto_contact_detection') ? $this->scanner()->scan($text) : [];
    }

    /** Returns the strike when content is not clean. */
    public function review(Influencer $creator, string $text, string $source): ?Strike
    {
        $f = $this->findings($text);

        return $f === [] ? null : $this->strike($creator, $f, $source);
    }

    public function strike(Influencer $creator, array $findings, string $source, ?string $reason = null): Strike
    {
        $ladder = new StrikeLadder((int) setting('trust.strike_warn_at', 1), (int) setting('trust.strike_hide_at', 2),
            (int) setting('trust.strike_suspend_at', 3), (int) setting('trust.hide_days', 7));
        $active = $creator->strikes()->where('is_active', true)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->count() + 1;
        $d = $ladder->actionFor($active);
        $reason ??= ContactScanner::describe($findings, $creator->locale ?: 'en');
        $strike = $creator->strikes()->create([
            'source' => $source, 'reason' => $reason, 'findings' => $findings, 'action' => $d['action'],
            'expires_at' => now()->addDays((int) setting('trust.strike_expiry_days', 90)),
        ]);
        if ($d['action'] === 'hide') {
            $creator->forceFill(['hidden_until' => now()->addDays($d['hide_days']), 'status_reason' => $reason])->save();
        } elseif ($d['action'] === 'suspend') {
            $creator->forceFill(['status' => 'suspended', 'status_reason' => $reason])->save();
        }
        app(Audit::class)->log('trust.strike', $creator, null, ['action' => $d['action'], 'source' => $source]);
        app(Notifier::class)->send($creator, 'strike.issued', ['reason' => $reason, 'action' => $d['action']]);

        return $strike;
    }
}
