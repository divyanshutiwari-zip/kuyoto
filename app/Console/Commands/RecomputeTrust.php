<?php

namespace App\Console\Commands;

use App\Domain\Trust\TrustScore;
use App\Models\Influencer;
use Illuminate\Console\Command;

class RecomputeTrust extends Command
{
    protected $signature = 'kuyoto:recompute-trust';

    protected $description = 'Recompute trust scores, completion rates and profile strength for all active creators';

    public function handle(TrustScore $trust): int
    {
        Influencer::where('status', 'active')->chunkById(300, function ($rows) use ($trust) {
            foreach ($rows as $i) {
                $done = $i->bookings()->where('state', 'completed')->count();
                $total = $i->bookings()->whereIn('state', ['completed', 'cancelled', 'refunded', 'resolved'])->count();
                $i->forceFill(['completion_rate' => $total ? round($done / $total * 100, 2) : 0, 'profile_strength' => $i->computeProfileStrength()])->saveQuietly();
                $trust->recompute($i);
            }
        });

        return self::SUCCESS;
    }
}
