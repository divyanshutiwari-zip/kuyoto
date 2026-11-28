<?php

namespace App\Domain\Settings;

use App\Domain\Audit\Audit;
use App\Models\Setting;
use App\Models\SettingHistory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Typed key/value business settings: one cached map, history + rollback on every change. */
class Settings
{
    public const CACHE_KEY = 'kuyoto.settings.v1';

    private ?array $map = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $map = $this->all();

        return array_key_exists($key, $map) && $map[$key] !== null && $map[$key] !== '' ? $map[$key] : $default;
    }

    public function all(): array
    {
        if ($this->map !== null) {
            return $this->map;
        }
        try {
            if (is_array($hit = Cache::get(self::CACHE_KEY))) {
                return $this->map = $hit;
            }
            // Not installed / not migrated yet: answer empty but cache nothing, so real settings load once the table exists.
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return $this->map = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()->get()->mapWithKeys(fn (Setting $s) => [$s->group.'.'.$s->key => $s->typedValue()])->all());
        } catch (Throwable) {
            return [];
        }
    }

    public function set(string $key, mixed $value, ?object $actor = null): bool
    {
        [$group, $name] = explode('.', $key, 2);
        $s = Setting::where('group', $group)->where('key', $name)->firstOrFail();
        $stored = SettingCaster::store($value, $s->type);
        if ($stored === $s->value) {
            return false;
        }
        SettingHistory::create(['setting_id' => $s->id, 'old_value' => $s->value, 'new_value' => $stored, 'admin_id' => $actor?->getKey()]);
        $before = $s->value;
        $s->update(['value' => $stored]);
        app(Audit::class)->log('setting.updated', $s, ['value' => $before], ['value' => $stored], $actor);
        $this->flush();

        return true;
    }

    public function rollback(SettingHistory $h, ?object $actor = null): void
    {
        $s = $h->setting;
        $this->set($s->group.'.'.$s->key, SettingCaster::cast($h->old_value, $s->type), $actor);
    }

    public function flush(): void
    {
        $this->map = null;
        Cache::forget(self::CACHE_KEY);
    }
}
