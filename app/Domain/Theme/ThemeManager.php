<?php

namespace App\Domain\Theme;

use App\Models\Offer;
use App\Models\Theme;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Live theme = seasonal schedule > running festival offer theme > active theme. */
class ThemeManager
{
    private array $memo = [];

    public function active(string $scope = 'website'): ?Theme
    {
        return $this->memo[$scope] ??= $this->resolve($scope);
    }

    private function resolve(string $scope): ?Theme
    {
        try {
            if (! Schema::hasTable('themes')) {
                return null;
            }
            $s = Theme::where('scope', $scope)->whereNotNull('starts_at')->where('starts_at', '<=', now())
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))->orderByDesc('starts_at')->first();
            if ($s) {
                return $s;
            }
            if ($scope === 'website' && ($tid = Offer::running()->whereNotNull('theme_id')->orderByDesc('starts_at')->value('theme_id'))) {
                return Theme::find($tid);
            }

            return Theme::where('scope', $scope)->where('is_active', true)->first();
        } catch (Throwable) {
            return null;
        }
    }

    public function css(string $scope = 'website'): string
    {
        return Cache::remember("theme.css.$scope", 300, function () use ($scope) {
            $t = $this->active($scope);

            return $t ? ThemeCss::render($t->tokens_light ?? [], $t->tokens_dark ?? [], $t->tokens_shared ?? []) : '';
        });
    }

    public function defaultMode(): string
    {
        return $this->active()?->default_mode ?? (string) setting('appearance.default_mode', 'dark');
    }

    public function flush(): void
    {
        $this->memo = [];
        Cache::forget('theme.css.website');
        Cache::forget('theme.css.panel');
    }
}
