<?php

namespace App\Domain\Settings;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use ZipArchive;

/**
 * Update Kuyoto from Superadmin → System → Update (no FTP, no terminal).
 *
 * An update is a ZIP of the project containing `kuyoto-update.json` ({"version":"1.7.0","notes":"…"}) at its root
 * (the root may sit inside a folder like "kuyoto/"). Steps: check → back up every file it will replace →
 * write files → run `kuyoto:upgrade` (migrations, new settings, cache clear). "Roll back" restores the files.
 * Never touched: .env, storage/, public/storage, .git. Libraries (vendor/, public/build/) update the same way.
 */
class SystemUpdater
{
    private const PROTECTED = ['.env', '.env.example.local', 'storage/', 'public/storage', '.git/', 'bootstrap/cache/', 'node_modules/'];

    public function dir(): string
    {
        $d = storage_path('app/updates');
        File::ensureDirectoryExists($d);

        return $d;
    }

    /** @return array{version:string, notes:string, files:int, root:string} */
    public function inspect(string $zipPath): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP zip extension is not enabled on this server.');
        }
        $z = new ZipArchive;
        if ($z->open($zipPath) !== true) {
            throw new RuntimeException('Not a valid ZIP file.');
        }
        $root = null;
        for ($i = 0; $i < $z->numFiles; $i++) {
            $n = str_replace('\\', '/', (string) $z->getNameIndex($i));
            if (str_ends_with($n, 'kuyoto-update.json') && ($root === null || strlen($n) < strlen($root.'kuyoto-update.json'))) {
                $root = substr($n, 0, -strlen('kuyoto-update.json'));
            }
        }
        if ($root === null) {
            $z->close();
            throw new RuntimeException('This ZIP is not a Kuyoto update (kuyoto-update.json missing).');
        }
        $meta = json_decode((string) $z->getFromName($root.'kuyoto-update.json'), true) ?: [];
        $files = 0;
        for ($i = 0; $i < $z->numFiles; $i++) {
            $rel = $this->relative((string) $z->getNameIndex($i), $root);
            if ($rel !== null && ! str_ends_with($rel, '/')) {
                $files++;
            }
        }
        $z->close();
        if (empty($meta['version']) || ! preg_match('/^\d+\.\d+\.\d+$/', (string) $meta['version'])) {
            throw new RuntimeException('kuyoto-update.json has no valid "version".');
        }

        return ['version' => $meta['version'], 'notes' => (string) ($meta['notes'] ?? ''), 'files' => $files, 'root' => $root, 'min' => $meta['min_version'] ?? null];
    }

    public function store(UploadedFile $f): string
    {
        $name = 'update-'.now()->format('Ymd-His').'.zip';
        $f->move($this->dir(), $name);

        return $this->dir().'/'.$name;
    }

    /** Download an update from the owner's own update URL (Settings → system.update_url). */
    public function download(string $url): string
    {
        if (! str_starts_with($url, 'https://')) {
            throw new RuntimeException('Update URL must be https.');
        }
        $path = $this->dir().'/update-'.now()->format('Ymd-His').'.zip';
        Http::timeout(300)->sink($path)->get($url)->throw();

        return $path;
    }

    /** Apply: returns a log array. Creates a rollback ZIP first. */
    public function apply(string $zipPath, bool $force = false): array
    {
        $info = $this->inspect($zipPath);
        $current = (string) config('kuyoto.version');
        if (! $force && version_compare($info['version'], $current, '<=')) {
            throw new RuntimeException("This update is v{$info['version']} — you already have v{$current}.");
        }
        if ($info['min'] && version_compare($current, $info['min'], '<')) {
            throw new RuntimeException("Install v{$info['min']} first (you have v{$current}).");
        }
        @set_time_limit(600);
        @ini_set('memory_limit', '1024M');
        $log = ["Updating v{$current} → v{$info['version']}"];
        $z = new ZipArchive;
        $z->open($zipPath);
        $backupPath = $this->dir()."/backup-v{$current}-".now()->format('Ymd-His').'.zip';
        $backup = new ZipArchive;
        $backup->open($backupPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $new = [];
        $todo = [];
        for ($i = 0; $i < $z->numFiles; $i++) {
            $rel = $this->relative((string) $z->getNameIndex($i), $info['root']);
            if ($rel === null || str_ends_with($rel, '/') || $rel === 'kuyoto-update.json') {
                continue;
            }
            $todo[$i] = $rel;
            $dest = base_path($rel);
            is_file($dest) ? $backup->addFile($dest, $rel) : $new[] = $rel;
        }
        $backup->addFromString('_kuyoto_rollback.json', json_encode(['from' => $current, 'to' => $info['version'], 'new_files' => $new, 'at' => now()->toIso8601String()]));
        $backup->close();
        $log[] = 'Backup saved: '.basename($backupPath).' ('.count($todo).' files)';

        foreach ($todo as $i => $rel) {
            $dest = base_path($rel);
            File::ensureDirectoryExists(dirname($dest));
            $stream = $z->getStream((string) $z->getNameIndex($i));
            if (! $stream || file_put_contents($dest.'.kuyoto-tmp', $stream) === false) {
                throw new RuntimeException("Could not write $rel — check folder permissions. Nothing is broken yet for files after this one; use Roll back.");
            }
            fclose($stream);
            rename($dest.'.kuyoto-tmp', $dest);
        }
        $z->close();
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        $log[] = count($todo).' files updated.';
        Artisan::call('kuyoto:upgrade');
        $log[] = trim(Artisan::output());
        $this->history(['version' => $info['version'], 'from' => $current, 'backup' => basename($backupPath), 'at' => now()->toDateTimeString(), 'notes' => $info['notes']]);

        return $log;
    }

    public function rollback(string $backupName): array
    {
        $path = $this->dir().'/'.basename($backupName);
        if (! is_file($path) || ! str_starts_with(basename($backupName), 'backup-')) {
            throw new RuntimeException('Backup not found.');
        }
        $z = new ZipArchive;
        $z->open($path);
        $meta = json_decode((string) $z->getFromName('_kuyoto_rollback.json'), true) ?: [];
        for ($i = 0; $i < $z->numFiles; $i++) {
            $rel = (string) $z->getNameIndex($i);
            if ($rel === '_kuyoto_rollback.json' || $this->relative($rel, '') === null) {
                continue;
            }
            File::ensureDirectoryExists(dirname(base_path($rel)));
            file_put_contents(base_path($rel), $z->getFromIndex($i));
        }
        $z->close();
        foreach ((array) ($meta['new_files'] ?? []) as $rel) {
            if ($this->relative($rel, '') !== null && is_file(base_path($rel))) {
                @unlink(base_path($rel));
            }
        }
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        Artisan::call('optimize:clear');

        return ['Restored files of v'.($meta['from'] ?? '?').'. Database changes (if any) stay — they are backward compatible.'];
    }

    public function backups(): array
    {
        return collect(File::files($this->dir()))->filter(fn ($f) => str_starts_with($f->getFilename(), 'backup-'))
            ->sortByDesc(fn ($f) => $f->getMTime())->map(fn ($f) => ['name' => $f->getFilename(), 'size' => round($f->getSize() / 1048576, 1), 'at' => date('Y-m-d H:i', $f->getMTime())])->values()->all();
    }

    public function historyList(): array
    {
        $p = $this->dir().'/history.json';

        return is_file($p) ? (json_decode((string) file_get_contents($p), true) ?: []) : [];
    }

    private function history(array $row): void
    {
        $h = $this->historyList();
        array_unshift($h, $row);
        file_put_contents($this->dir().'/history.json', json_encode(array_slice($h, 0, 50), JSON_PRETTY_PRINT));
    }

    /** Path inside the project, or null when it's outside / protected / suspicious. */
    private function relative(string $name, string $root): ?string
    {
        $name = str_replace('\\', '/', $name);
        if ($root !== '' && ! str_starts_with($name, $root)) {
            return null;
        }
        $rel = ltrim(substr($name, strlen($root)), '/');
        if ($rel === '' || str_contains($rel, '..') || str_contains($rel, "\0") || preg_match('#^[a-zA-Z]:#', $rel)) {
            return null;
        }
        foreach (self::PROTECTED as $p) {
            if ($rel === rtrim($p, '/') || str_starts_with($rel, $p)) {
                return null;
            }
        }

        return $rel;
    }
}
