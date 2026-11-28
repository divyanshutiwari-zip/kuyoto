<?php

namespace App\Domain\Verification;

use App\Models\Influencer;
use App\Models\User;

/**
 * Owner decision D2: accounts are active on signup; specific features require specific
 * verifications, chosen by the owner in Superadmin → Verification rules (settings `verification.matrix`).
 * Matrix shape: {"creator": {"payout.request": ["phone","kyc","bank"], ...}, "brand": {...}}
 */
class VerificationRules
{
    public const FEATURES = [
        'creator' => [
            'directory.listed' => 'Directory / search me dikhna',
            'booking.receive' => 'Booking requests receive karna',
            'payout.request' => 'Payout request karna',
            'badge.verified' => 'Verified badge milna',
            'ads.create' => 'Ads / promotions chalana',
            'campaign.apply' => 'Open campaigns me apply karna',
            'media.video_upload' => 'Video upload karna',
        ],
        'brand' => [
            'booking.create' => 'Booking karna',
            'campaign.publish' => 'Open campaign publish karna',
            'ads.create' => 'Ads chalana',
            'chat.start' => 'Chat shuru karna',
        ],
    ];

    public const TYPES = ['email' => 'Email OTP', 'phone' => 'Phone OTP', 'kyc' => 'KYC (PAN)', 'social' => 'Social proof (admin check)', 'bank' => 'Bank / UPI', 'face' => 'Face photo check', 'gst' => 'GST (brand)'];

    /** @return array<int, string> */
    public function requiredFor(string $feature, string $audience): array
    {
        $m = (array) setting('verification.matrix', []);

        return array_values(array_intersect((array) ($m[$audience][$feature] ?? []), array_keys(self::TYPES)));
    }

    /** @return array<int, string> missing verification types (empty = allowed) */
    public function missing(User|Influencer $actor, string $feature): array
    {
        $aud = $actor instanceof Influencer ? 'creator' : 'brand';
        $missing = [];
        foreach ($this->requiredFor($feature, $aud) as $type) {
            $ok = match ($type) {
                'email' => $actor->email_verified_at !== null,
                'phone' => $actor->phone_verified_at !== null,
                'social' => $actor instanceof Influencer ? (bool) $actor->is_verified : true,
                'face' => $actor instanceof Influencer ? ! empty($actor->face_photo_path) : true,
                default => $actor->verificationsList()->where('type', $type)->where('status', 'approved')->exists(),
            };
            if (! $ok) {
                $missing[] = $type;
            }
        }

        return $missing;
    }

    public function passes(User|Influencer $actor, string $feature): bool
    {
        return $this->missing($actor, $feature) === [];
    }
}
