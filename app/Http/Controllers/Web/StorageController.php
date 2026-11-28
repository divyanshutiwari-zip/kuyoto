<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;

/**
 * Serves public uploads when the `public/storage` link is missing (common on Windows/WAMP,
 * where `php artisan storage:link` needs admin rights). When the link exists the web server
 * answers these files itself and this route is never hit.
 */
class StorageController extends Controller
{
    private const TYPES = ['webp' => 'image/webp', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'svg' => 'image/svg+xml', 'avif' => 'image/avif', 'mp4' => 'video/mp4', 'pdf' => 'application/pdf'];

    public function show(string $path)
    {
        $path = str_replace('\\', '/', $path);
        abort_if($path === '' || str_contains($path, '..') || str_starts_with($path, '/') || str_contains($path, "\0"), 404);
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        abort_unless(isset(self::TYPES[$ext]), 404);
        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);

        $headers = ['Content-Type' => self::TYPES[$ext], 'Cache-Control' => 'public, max-age=31536000, immutable', 'X-Content-Type-Options' => 'nosniff'];
        if ($ext === 'svg') {
            $headers['Content-Security-Policy'] = "default-src 'none'; style-src 'unsafe-inline'; sandbox";
        }

        return response()->file($disk->path($path), $headers);
    }
}
