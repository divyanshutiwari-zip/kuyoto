<?php

namespace App\Http\Controllers\Web;

use App\Domain\Ads\AdService;
use App\Http\Controllers\Controller;
use App\Models\Ad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AdClickController extends Controller
{
    public function go(Request $r, Ad $ad, AdService $ads)
    {
        abort_unless($ad->status === 'approved', 404);
        // Count one click per visitor per ad per hour (bots & double-clicks don't drain budgets).
        $url = Cache::add('adclk.'.$ad->id.'.'.sha1($r->ip().$r->userAgent()), 1, 3600) ? $ads->click($ad) : $ad->target_url;
        abort_unless(preg_match('#^https?://#i', (string) $url) || str_starts_with((string) $url, '/'), 404);

        return redirect()->away($url)->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
