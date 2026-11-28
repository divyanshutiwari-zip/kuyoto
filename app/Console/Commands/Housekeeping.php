<?php

namespace App\Console\Commands;

use App\Models\AnalyticsEvent;
use App\Models\Influencer;
use App\Models\OtpCode;
use App\Models\Strike;
use Illuminate\Console\Command;

class Housekeeping extends Command
{
    protected $signature = 'kuyoto:housekeeping';

    protected $description = 'Daily clean-up: expired OTPs, old analytics, expired strikes/hides, ended vacations & features';

    public function handle(): int
    {
        OtpCode::where('expires_at', '<', now()->subDay())->delete();
        AnalyticsEvent::where('created_at', '<', now()->subDays((int) setting('analytics.retention_days', 400)))->delete();
        Strike::where('is_active', true)->whereNotNull('expires_at')->where('expires_at', '<', now())->update(['is_active' => false]);
        Influencer::whereNotNull('hidden_until')->where('hidden_until', '<', now())->update(['hidden_until' => null]);
        Influencer::where('vacation_mode', true)->whereNotNull('vacation_until')->where('vacation_until', '<', now()->toDateString())->update(['vacation_mode' => false, 'vacation_until' => null]);
        Influencer::where('is_featured', true)->whereNotNull('featured_until')->where('featured_until', '<', now())->update(['is_featured' => false]);
        $this->info('Housekeeping done.');

        return self::SUCCESS;
    }
}
