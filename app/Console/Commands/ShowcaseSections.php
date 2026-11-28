<?php

namespace App\Console\Commands;

use App\Models\Menu;
use App\Models\Page;
use Illuminate\Console\Command;

/** v1.9: put the "Our work" sections on the homepage (once) and add "Our work" to the header/footer menus. Safe to re-run. */
class ShowcaseSections extends Command
{
    protected $signature = 'kuyoto:showcase-sections';

    protected $description = 'Add Our work (reels, case studies, reviews, client brands) sections to the homepage and menus';

    public function handle(): int
    {
        $home = Page::where('slug', 'home')->first();
        if ($home && ! $home->sections()->where('type', 'like', 'showcase_%')->exists()) {
            $after = (int) ($home->sections()->where('type', 'creators_spotlight')->value('sort') ?? 3);
            $home->sections()->where('sort', '>', $after)->increment('sort', 4);
            $add = [['showcase_brands', []], ['showcase_reels', []], ['showcase_cases', ['background' => 'surface']], ['showcase_reviews', []]];
            foreach ($add as $k => [$type, $settings]) {
                $home->sections()->create(['type' => $type, 'content' => ['en' => []], 'settings' => $settings ?: null, 'sort' => $after + 1 + $k, 'is_visible' => true]);
            }
            // The old typed-in testimonials / work blocks stay, but hidden — the library versions replace them.
            $home->sections()->whereIn('type', ['testimonials', 'work_showcase'])->update(['is_visible' => false]);
            $this->info('Homepage: Our work sections added.');
        }
        foreach (['header' => 'Our work', 'footer_3' => 'Our work'] as $loc => $label) {
            $m = Menu::where('location', $loc)->first();
            if ($m && ! $m->items()->where('url', '/work')->exists()) {
                $m->items()->create(['label' => ['en' => $label, 'hi' => 'हमारा काम'], 'url' => '/work', 'sort' => $loc === 'header' ? 3 : 1, 'is_visible' => true]);
            }
        }
        \Illuminate\Support\Facades\Cache::increment('cms.version');

        return self::SUCCESS;
    }
}
