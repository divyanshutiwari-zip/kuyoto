<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Every DB test gets the full seed (settings, catalog, CMS, demo creators/brands) once per run. */
    protected $seed = true;

    protected function setUp(): void
    {
        \Database\Seeders\DemoSeeder::$force = true;
        parent::setUp();
        $this->withoutVite();
        // Older money tests assert exact totals; the automatic first-booking discount is tested on its own in V16Test.
        rescue(fn () => \App\Models\Setting::where('group', 'pricing')->where('key', 'first_booking_percent')->update(['value' => '0']), null, false);
        // Older tests cover the (now optional, off by default) brand↔creator chat; V161Test checks it stays off by default.
        rescue(fn () => \App\Models\Setting::where('group', 'features')->where('key', 'chat')->update(['value' => 'true']), null, false);
        rescue(fn () => app(\App\Domain\Settings\Settings::class)->flush(), null, false);
    }
}
