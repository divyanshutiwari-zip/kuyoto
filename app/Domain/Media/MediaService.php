<?php

namespace App\Domain\Media;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/** Safe image uploads: MIME sniff, re-encode to WebP (strips EXIF/payloads), resize, random names. */
class MediaService
{
    public const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    public function image(UploadedFile $file, string $folder, int $maxSide = 2000, ?object $by = null, bool $private = false, bool $record = true): Media|string
    {
        if (! $file->isValid()) {
            $this->reject($file, __('ui.media.too_big'));
        }
        $mime = (string) $file->getMimeType();
        if (in_array($mime, ['image/heic', 'image/heif'], true)) {
            $this->reject($file, __('ui.media.heic'));
        }
        if (! in_array($mime, self::IMAGE_MIMES, true)) {
            $this->reject($file, __('ui.media.bad_type'));
        }
        @ini_set('memory_limit', '512M'); // 12–48 MP phone photos need room to decode
        $src = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $src) {
            $this->reject($file, __('ui.media.unreadable'));
        }
        $src = $this->orient($src, $file->getRealPath(), $mime);
        [$w, $h] = [imagesx($src), imagesy($src)];
        if (max($w, $h) > $maxSide) {
            $r = $maxSide / max($w, $h);
            $dst = imagecreatetruecolor($nw = max(1, (int) round($w * $r)), $nh = max(1, (int) round($h * $r)));
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($src);
            [$src, $w, $h] = [$dst, $nw, $nh];
        }
        [$bin, $ext, $outMime] = $this->encode($src);
        imagedestroy($src);
        $disk = $private ? config('kuyoto.private_disk') : config('kuyoto.media_disk');
        $path = $folder.'/'.now()->format('Y/m').'/'.Str::random(40).'.'.$ext;
        if (! Storage::disk($disk)->put($path, $bin, $private ? 'private' : 'public')) {
            $this->reject($file, __('ui.media.save_failed'));
        }
        if (! $record) {
            return $path;
        }

        return Media::create(['disk' => $disk, 'path' => $path, 'original_name' => Str::limit($file->getClientOriginalName(), 180, ''), 'mime' => $outMime,
            'size' => strlen($bin), 'width' => $w, 'height' => $h, 'folder' => $folder, 'uploaded_by' => $by?->getKey()]);
    }

    /** WebP when this PHP build supports it (most do), otherwise high-quality JPEG — never a broken file. */
    private function encode(\GdImage $img): array
    {
        $q = (int) setting('media.webp_quality', 82);
        if (function_exists('imagewebp') && (gd_info()['WebP Support'] ?? false)) {
            ob_start();
            $ok = @imagewebp($img, null, $q);
            $bin = (string) ob_get_clean();
            if ($ok && strlen($bin) > 100) {
                return [$bin, 'webp', 'image/webp'];
            }
        }
        $bg = imagecreatetruecolor(imagesx($img), imagesy($img));
        imagefill($bg, 0, 0, imagecolorallocate($bg, 255, 255, 255));
        imagecopy($bg, $img, 0, 0, 0, 0, imagesx($img), imagesy($img));
        ob_start();
        imagejpeg($bg, null, max(70, $q));
        imagedestroy($bg);

        return [(string) ob_get_clean(), 'jpg', 'image/jpeg'];
    }

    /** Phone cameras store rotation in EXIF; without this, portrait selfies came out sideways. */
    private function orient(\GdImage $img, string $path, string $mime): \GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $img;
        }
        $o = (int) (@exif_read_data($path)['Orientation'] ?? 1);
        $rot = match ($o) { 3 => 180, 6 => -90, 8 => 90, default => 0 };
        if ($rot !== 0 && ($r = imagerotate($img, $rot, 0))) {
            imagedestroy($img);
            $img = $r;
        }

        return $img;
    }

    /** A clear form error on the right field instead of a 500 page. */
    private function reject(UploadedFile $file, string $message): never
    {
        $field = 'file';
        foreach (\Illuminate\Support\Arr::dot(request()?->allFiles() ?? []) as $k => $f) {
            if ($f === $file) {
                $field = $k;
                break;
            }
        }

        throw \Illuminate\Validation\ValidationException::withMessages([$field => $message]);
    }

    /** Private documents (KYC, proofs, evidence) — never public, images re-encoded, PDFs size-checked. */
    public function document(UploadedFile $file, string $folder): string
    {
        if (in_array($file->getMimeType(), self::IMAGE_MIMES, true)) {
            return $this->image($file, $folder, 2400, null, true, false);
        }
        if ($file->getMimeType() !== 'application/pdf') {
            throw new RuntimeException(__('ui.media.bad_type'));
        }

        return $file->storeAs($folder.'/'.now()->format('Y/m'), Str::random(40).'.pdf', config('kuyoto.private_disk'));
    }

    public function absolutePath(string $path, bool $private = false): ?string
    {
        $disk = Storage::disk($private ? config('kuyoto.private_disk') : config('kuyoto.media_disk'));
        if (method_exists($disk, 'path')) {
            try {
                return $disk->path($path);
            } catch (\Throwable) {
            }
        }
        $tmp = tempnam(sys_get_temp_dir(), 'ky');
        file_put_contents($tmp, $disk->get($path));

        return $tmp;
    }
}
