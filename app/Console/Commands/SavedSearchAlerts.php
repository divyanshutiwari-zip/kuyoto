<?php

namespace App\Console\Commands;

use App\Domain\Notify\Notifier;
use App\Domain\Search\CreatorSearch;
use App\Models\SavedSearch;
use Illuminate\Console\Command;

class SavedSearchAlerts extends Command
{
    protected $signature = 'kuyoto:saved-search-alerts';

    protected $description = 'Notify brands about new creators matching their saved searches';

    public function handle(CreatorSearch $search, Notifier $notify): int
    {
        SavedSearch::where('alert', true)->with('user')->chunkById(200, function ($rows) use ($search, $notify) {
            foreach ($rows as $s) {
                $since = $s->last_alerted_at ?? $s->created_at;
                $n = $search->query((array) $s->query)->where('influencers.created_at', '>', $since)->count();
                if ($n > 0 && $s->user) {
                    $notify->send($s->user, 'search.new_matches', ['count' => $n, 'search' => $s->name, 'url' => route('brand.discover', (array) $s->query)]);
                }
                $s->update(['last_alerted_at' => now()]);
            }
        });

        return self::SUCCESS;
    }
}
