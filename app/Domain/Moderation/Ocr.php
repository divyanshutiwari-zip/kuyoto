<?php

namespace App\Domain\Moderation;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Throwable;

/** Reads text from images to catch numbers written on photos. Drivers: tesseract | google | none. */
class Ocr
{
    public function read(string $absolutePath): string
    {
        try {
            return match (config('kuyoto.ocr_driver')) {
                'tesseract' => $this->tesseract($absolutePath),
                'google' => $this->google($absolutePath),
                default => '',
            };
        } catch (Throwable $e) {
            Log::warning('OCR failed: '.$e->getMessage());

            return '';
        }
    }

    private function tesseract(string $path): string
    {
        $p = new Process(['tesseract', $path, 'stdout', '-l', 'eng+hin', '--psm', '11']);
        $p->setTimeout(30)->run();
        if (! $p->isSuccessful()) {
            $p = new Process(['tesseract', $path, 'stdout', '--psm', '11']);
            $p->setTimeout(30)->run();
        }

        return $p->isSuccessful() ? $p->getOutput() : '';
    }

    private function google(string $path): string
    {
        $key = config('services.google_vision.key');
        if (! $key) {
            return '';
        }
        $r = Http::timeout(20)->post('https://vision.googleapis.com/v1/images:annotate?key='.$key, ['requests' => [[
            'image' => ['content' => base64_encode((string) file_get_contents($path))], 'features' => [['type' => 'TEXT_DETECTION']],
        ]]]);

        return (string) data_get($r->json(), 'responses.0.fullTextAnnotation.text', '');
    }
}
