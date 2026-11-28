<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class WarmSitemap extends Command
{
    protected $signature = 'kuyoto:sitemap';

    protected $description = 'Rebuild the cached sitemap.xml';

    public function handle(): int
    {
        Cache::increment('cms.version');
        app(\App\Http\Controllers\Web\SeoFilesController::class)->sitemap();
        Cache::put('doctor.sitemap_at', now()->toIso8601String(), now()->addDays(30));
        $this->info('Sitemap rebuilt.');

        return self::SUCCESS;
    }
}
