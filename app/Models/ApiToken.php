<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Bearer token for the mobile app. Only the SHA-256 hash is stored. */
class ApiToken extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function tokenable(): \Illuminate\Database\Eloquent\Relations\MorphTo
    {
        return $this->morphTo();
    }

    /** @return array{0: self, 1: string} model + the plain token (shown once) */
    public static function issue(Model $owner, string $name = 'app', ?string $ip = null): array
    {
        $plain = Str::random(48);
        $days = (int) setting('api.token_days', 90);
        $t = static::create(['tokenable_type' => $owner->getMorphClass(), 'tokenable_id' => $owner->getKey(), 'name' => mb_substr($name, 0, 80), 'token' => hash('sha256', $plain),
            'expires_at' => $days > 0 ? now()->addDays($days) : null, 'ip' => $ip]);

        return [$t, $t->id.'|'.$plain];
    }

    public static function findByPlain(?string $bearer): ?self
    {
        if (! $bearer || ! str_contains($bearer, '|')) {
            return null;
        }
        [$id, $plain] = explode('|', $bearer, 2);
        $t = static::find((int) $id);

        return $t && hash_equals($t->token, hash('sha256', $plain)) && (! $t->expires_at || $t->expires_at->isFuture()) ? $t : null;
    }
}
