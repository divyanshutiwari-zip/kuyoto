<?php

namespace App\Domain\Settings;

/**
 * Feature flags from the `features` settings group. A flag value can be a bool or a
 * scoped rule {"enabled": true, "plans": ["pro-creator"], "cities": [12], "starts_at": "...", "ends_at": "..."}.
 */
class Feature
{
    public function enabled(string $flag, ?object $actor = null): bool
    {
        $v = setting('features.'.$flag, false);
        if (! is_array($v)) {
            return (bool) $v;
        }
        if (empty($v['enabled'])) {
            return false;
        }
        $now = now();
        if (! empty($v['starts_at']) && $now->lt($v['starts_at'])) {
            return false;
        }
        if (! empty($v['ends_at']) && $now->gt($v['ends_at'])) {
            return false;
        }
        if ($actor && ! empty($v['plans']) && ! in_array(app(Entitlements::class)->planSlug($actor), $v['plans'], true)) {
            return false;
        }
        if ($actor && ! empty($v['cities']) && ! in_array((int) ($actor->city_id ?? 0), array_map('intval', $v['cities']), true)) {
            return false;
        }
        if ($actor && ! empty($v['users']) && ! in_array($actor->public_id ?? null, $v['users'], true)) {
            return false;
        }

        return true;
    }
}
