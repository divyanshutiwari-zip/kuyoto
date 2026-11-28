<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Media\MediaService;
use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

/** Media library: images auto-resized to WebP, alt text per language, folders, usage-safe delete. */
class MediaController extends Controller
{
    public function __construct(private readonly MediaService $media) {}

    private function list(Request $r)
    {
        return Media::query()->when($r->query('folder'), fn ($q, $f) => $q->where('folder', $f))
            ->when($r->query('q'), fn ($q, $s) => $q->where('original_name', 'like', '%'.addcslashes($s, '%_').'%'))
            ->latest()->paginate(48)->withQueryString()->through(fn (Media $m) => ['id' => $m->id, 'url' => $m->url(), 'path' => $m->path, 'name' => $m->original_name, 'w' => $m->width, 'h' => $m->height,
                'size' => $m->size, 'alt' => $m->alt ?? ['en' => ''], 'folder' => $m->folder, 'at' => $m->created_at?->toDateString()]);
    }

    public function index(Request $r)
    {
        return Inertia::render('Admin/Media', ['items' => $this->list($r), 'folders' => Media::query()->distinct()->pluck('folder'), 'filters' => $r->only('folder', 'q')]);
    }

    /** JSON for the media picker modal. */
    public function browse(Request $r)
    {
        return response()->json($this->list($r));
    }

    public function upload(Request $r)
    {
        $r->validate(['files' => 'required|array|max:20', 'files.*' => 'file|image|mimes:jpg,jpeg,png,webp,gif|max:'.((int) setting('media.max_upload_kb', 8192)), 'folder' => 'nullable|alpha_dash|max:40']);
        $out = [];
        foreach ($r->file('files') as $f) {
            $m = $this->media->image($f, $r->input('folder', 'cms'), (int) setting('media.max_side_px', 2000), $r->user('admin'));
            $out[] = ['id' => $m->id, 'url' => $m->url(), 'path' => $m->path];
        }
        if ($r->wantsJson()) {
            return response()->json(['items' => $out]);
        }

        return $this->ok(count($out).' file(s) uploaded.', ['uploaded' => $out]);
    }

    public function update(Request $r, Media $media)
    {
        $d = $r->validate(['alt' => 'nullable|array', 'alt.*' => 'nullable|string|max:200', 'folder' => 'nullable|alpha_dash|max:40']);
        $media->update(['alt' => array_filter($d['alt'] ?? []), 'folder' => $d['folder'] ?? $media->folder]);

        return $this->ok('Saved.');
    }

    public function destroy(Media $media)
    {
        $used = \App\Models\PageSection::where('content', 'like', '%'.addcslashes($media->path, '%_').'%')->exists()
            || \App\Models\Setting::where('value', 'like', '%'.addcslashes($media->path, '%_').'%')->exists()
            || \App\Models\BlogPost::where('cover_path', $media->path)->exists();
        if ($used && ! request()->boolean('force')) {
            return $this->fail('This image is used on a page/setting/post. Replace it there first (or force delete).');
        }
        Storage::disk($media->disk)->delete($media->path);
        $media->delete();

        return $this->ok('Deleted.');
    }
}
