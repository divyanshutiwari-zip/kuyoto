<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Adds notification templates introduced in newer versions. Never changes templates the owner edited. */
class NotificationTemplatesUpgradeSeeder extends Seeder
{
    public function run(): void
    {
        app(ContentSeeder::class)->templates();
    }
}
