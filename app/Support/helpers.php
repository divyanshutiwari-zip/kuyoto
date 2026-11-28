<?php

use App\Domain\Settings\Settings;
use Illuminate\Support\Facades\Storage;

if (! function_exists('setting')) {
    /** setting('commerce.gst_percent') — cached, editable from Superadmin. */
    function setting(string $key, mixed $default = null): mixed
    {
        return app(Settings::class)->get($key, $default);
    }
}

if (! function_exists('feature')) {
    function feature(string $flag, ?object $actor = null): bool
    {
        return app(\App\Domain\Settings\Feature::class)->enabled($flag, $actor);
    }
}

if (! function_exists('media_url')) {
    function media_url(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }
        if (preg_match('#^(https?:)?//#', $path) || str_starts_with($path, 'data:')) {
            return $path;
        }
        if (preg_match('#^(images|brand)/#', $path)) {
            return asset($path);
        }

        $disk = (string) config('kuyoto.media_disk', 'public');
        // Local public disk: build the URL from the CURRENT request (host + sub-folder), not APP_URL.
        // A wrong APP_URL (localhost vs 127.0.0.1, WAMP sub-folder, domain change) used to break every photo.
        if (config("filesystems.disks.$disk.driver") === 'local' && empty(config('kuyoto.media_url'))) {
            return url('storage/'.ltrim(str_replace('\\', '/', $path), '/'));
        }
        if ($disk === 'public' && config('kuyoto.media_url')) {
            return rtrim((string) config('kuyoto.media_url'), '/').'/'.ltrim($path, '/');
        }

        return Storage::disk($disk)->url($path);
    }
}

if (! function_exists('rupees')) {
    /** 6357000 paise -> "₹63,570" (Indian grouping). */
    function rupees(int $paise, bool $decimals = false): string
    {
        $abs = abs($paise);
        $int = (string) intdiv($abs, 100);
        $last3 = substr($int, -3);
        $rest = substr($int, 0, -3);
        $g = $rest !== '' ? preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest).','.$last3 : $last3;

        return ($paise < 0 ? '-' : '').'₹'.$g.($decimals ? '.'.str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT) : '');
    }
}

if (! function_exists('compact_number')) {
    function compact_number(int $n): string
    {
        $f = fn ($v) => rtrim(rtrim(number_format($v, 1), '0'), '.');

        return match (true) {
            $n >= 10000000 => $f($n / 10000000).'Cr',
            $n >= 100000 => $f($n / 100000).'L',
            $n >= 1000 => $f($n / 1000).'K',
            default => (string) $n,
        };
    }
}

if (! function_exists('admin_url')) {
    function admin_url(string $path = ''): string
    {
        return url(trim((string) config('kuyoto.admin_path'), '/').($path !== '' ? '/'.ltrim($path, '/') : ''));
    }
}

if (! function_exists('actor')) {
    /** Current signed-in actor across guards (admin > creator > brand). */
    function actor(): ?object
    {
        return auth('admin')->user() ?? auth('influencer')->user() ?? auth('web')->user();
    }
}

if (! function_exists('follower_ranges')) {
    /** discovery.follower_ranges → [[min, max (0 = no limit), label], …]. Accepts [{min,max,label}] or [[min,max,label]]. */
    function follower_ranges(): array
    {
        $out = [];
        foreach ((array) setting('discovery.follower_ranges', []) as $r) {
            if (! is_array($r)) {
                continue;
            }
            $min = (int) ($r['min'] ?? $r[0] ?? 0);
            $max = (int) ($r['max'] ?? $r[1] ?? 0);
            $label = (string) ($r['label'] ?? $r[2] ?? ($min.'+'));
            $out[] = [$min, $max, $label];
        }

        return $out;
    }
}

if (! function_exists('sql_month')) {
    /** "YYYY-MM" expression that works on MySQL and SQLite (tests). */
    function sql_month(string $column): string
    {
        return \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'sqlite' ? "strftime('%Y-%m', $column)" : "DATE_FORMAT($column, '%Y-%m')";
    }
}
