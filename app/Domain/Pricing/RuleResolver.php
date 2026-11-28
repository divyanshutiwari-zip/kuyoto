<?php

namespace App\Domain\Pricing;

/** influencer > city+category > city > category > global; missing values fall through. */
final class RuleResolver
{
    private const PRIORITY = ['influencer' => 5, 'city_category' => 4, 'city' => 3, 'category' => 2, 'global' => 1];

    private const FIELDS = ['brand_markup_percent', 'platform_fee_flat', 'influencer_commission_percent', 'gst_percent'];

    /** @param array<int, array<string, mixed>> $rules */
    public function resolve(array $rules, ?int $influencerId, ?int $cityId, array $categoryIds): CommissionRule
    {
        $hits = array_values(array_filter($rules, fn ($r) => match ($r['scope'] ?? '') {
            'influencer' => $influencerId !== null && (int) ($r['influencer_id'] ?? 0) === $influencerId,
            'city_category' => $cityId !== null && (int) ($r['city_id'] ?? 0) === $cityId && in_array((int) ($r['category_id'] ?? 0), $categoryIds, true),
            'city' => $cityId !== null && (int) ($r['city_id'] ?? 0) === $cityId,
            'category' => in_array((int) ($r['category_id'] ?? 0), $categoryIds, true),
            'global' => true,
            default => false,
        }));
        usort($hits, fn ($a, $b) => self::PRIORITY[$b['scope']] <=> self::PRIORITY[$a['scope']]);
        $v = [];
        $source = 'global';
        foreach ($hits as $r) {
            foreach (self::FIELDS as $f) {
                if (! array_key_exists($f, $v) && isset($r[$f]) && $r[$f] !== '') {
                    $v[$f] = $r[$f];
                    if (count($v) === 1) {
                        $source = $r['scope'];
                    }
                }
            }
        }

        return new CommissionRule((float) ($v['brand_markup_percent'] ?? 0), (int) ($v['platform_fee_flat'] ?? 0),
            (float) ($v['influencer_commission_percent'] ?? 0), (float) ($v['gst_percent'] ?? 0), $source);
    }
}
