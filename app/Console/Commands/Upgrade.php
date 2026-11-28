<?php

namespace App\Console\Commands;

use App\Domain\Cms\Hinglish;
use App\Models\PageSection;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

/**
 * One command after copying a new version over an existing install:
 *   php artisan kuyoto:upgrade
 * Runs new migrations, adds new settings (never overwrites yours), moves old Hinglish
 * "English" CMS text to real English (Hinglish stays available in the language menu), clears caches.
 */
class Upgrade extends Command
{
    protected $signature = 'kuyoto:upgrade {--no-migrate : Skip database migrations}';

    protected $description = 'Upgrade an existing Kuyoto install to this version (safe to run more than once)';

    public function handle(): int
    {
        if (! $this->option('no-migrate')) {
            $this->call('migrate', ['--force' => true]);
        }
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\SettingsSeeder', '--force' => true]);
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\NotificationTemplatesUpgradeSeeder', '--force' => true]);

        // v1.7: new staff permissions (Site Doctor, Emails) + ready-made roles (HR, Sales, Developer, SEO…).
        // Existing roles keep the owner's ticks; template roles are only created when missing.
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (config('permissions') as $perms) {
            foreach (array_keys($perms) as $p) {
                \Spatie\Permission\Models\Permission::findOrCreate($p, 'admin');
            }
        }
        foreach (config('role_presets') as $preset) {
            if (! \Spatie\Permission\Models\Role::where('guard_name', 'admin')->where('name', $preset['name'])->exists()) {
                \Spatie\Permission\Models\Role::create(['name' => $preset['name'], 'guard_name' => 'admin'])->syncPermissions($preset['permissions']);
            }
        }
        if ($admin = \Spatie\Permission\Models\Role::where('guard_name', 'admin')->where('name', 'Admin')->first()) {
            $admin->givePermissionTo(['maintenance.view', 'maintenance.run', 'maintenance.update', 'emails.view', 'emails.send', 'showcase.edit']);
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        // v1.8: icons instead of keyboard emojis — clean seeded text in templates, CMS sections and translations (owner text stays otherwise unchanged).
        $clean = 0;
        foreach (\App\Models\NotificationTemplate::cursor() as $n) {
            if (\App\Support\Emoji::has((string) $n->subject.$n->body)) {
                $n->forceFill(['subject' => $n->subject ? trim(\App\Support\Emoji::strip($n->subject)) : $n->subject, 'body' => trim(\App\Support\Emoji::strip((string) $n->body))])->saveQuietly();
                $clean++;
            }
        }
        foreach (PageSection::cursor() as $sec) {
            $before = json_encode($sec->content);
            $after = \App\Support\Emoji::deep((array) $sec->content);
            if (json_encode($after) !== $before) {
                $sec->forceFill(['content' => $after])->saveQuietly();
                $clean++;
            }
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('translations')) {
            foreach (\App\Models\Translation::cursor() as $tr) {
                if (\App\Support\Emoji::has((string) $tr->value)) {
                    $tr->forceFill(['value' => trim(\App\Support\Emoji::strip((string) $tr->value))])->saveQuietly();
                    $clean++;
                }
            }
        }
        $this->info("Emojis replaced by icons/cleaned in {$clean} record(s).");

        // v1.9: "Our work" permission for content/marketing/sales template roles + library sections on the homepage + menu links.
        foreach (config('role_presets') as $preset) {
            if (in_array('showcase.edit', $preset['permissions'], true) && ($role = \Spatie\Permission\Models\Role::where('guard_name', 'admin')->where('name', $preset['name'])->first())) {
                $role->givePermissionTo('showcase.edit');
            }
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $this->call('kuyoto:showcase-sections');

        \App\Support\IndiaCities::backfill();
        // First run of 1.6: create the tester accounts once (owner can delete them any time).
        // First run of 1.6 on THIS install: create the tester accounts once (owner can delete them any time).
        // The marker stores a hash of this install's APP_KEY, so a marker copied from another machine doesn't count.
        $mark = storage_path('app/.test-accounts-made');
        $sig = hash('sha256', (string) config('app.key'));
        if (! is_file($mark) || trim((string) file_get_contents($mark)) !== $sig) {
            $this->call('kuyoto:test-accounts');
            @file_put_contents($mark, $sig);
        }

        $changed = 0;
        foreach (PageSection::cursor() as $s) {
            $content = (array) $s->content;
            if (empty($content['en'])) {
                continue;
            }
            $before = json_encode($content['en']);
            $content['en'] = $this->english($content['en']);
            if (json_encode($content['en']) !== $before) {
                $s->forceFill(['content' => $content])->saveQuietly();
                $changed++;
            }
        }
        $this->info("CMS sections switched to English: {$changed}");

        Cache::increment('cms.version');
        app(\App\Domain\Cms\CmsData::class)->flush();
        app(\App\Support\Translations::class)->flush();
        Artisan::call('optimize:clear');
        $this->info('Kuyoto is up to date ('.config('kuyoto.version').').');

        return self::SUCCESS;
    }

    private function english(mixed $v): mixed
    {
        if (is_string($v)) {
            return Hinglish::englishFor($v) ?? $v;
        }
        if (is_array($v)) {
            foreach ($v as $k => $x) {
                $v[$k] = $this->english($x);
            }
        }

        return $v;
    }
}
