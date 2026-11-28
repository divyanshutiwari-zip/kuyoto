<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class DatabaseSeeder extends Seeder
{
    /** php artisan migrate --seed. Safe to re-run: never overwrites values you edited in Superadmin. */
    public function run(): void
    {
        $this->call([SettingsSeeder::class, CatalogSeeder::class, ContentSeeder::class]);
        if (DemoSeeder::$force || app()->environment('local')) {
            $this->call(DemoSeeder::class);
            $this->call(DemoShowcaseSeeder::class);
        }
        Cache::flush();
        $this->command?->info('Seeded. Next: php artisan kuyoto:make-superadmin');
    }
}
