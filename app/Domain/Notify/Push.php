<?php

namespace App\Domain\Notify;

use App\Models\DeviceToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Phone notifications for the mobile app (Firebase Cloud Messaging, HTTP v1).
 * Needs FCM_PROJECT_ID + FCM_CREDENTIALS (path to the Firebase service-account JSON, kept outside public/).
 * Without them every push is written to the log, so the app flow can be tested without Firebase.
 */
class Push
{
    public function send(object $to, string $title, string $body, array $data = []): int
    {
        $tokens = DeviceToken::where('owner_type', $to->getMorphClass())->where('owner_id', $to->id)->pluck('token');
        if ($tokens->isEmpty()) {
            return 0;
        }
        $data = array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $data);
        if (! $this->configured()) {
            Log::channel('single')->info('[Push x'.$tokens->count()."] {$title} — {$body} ".json_encode($data, JSON_UNESCAPED_UNICODE));

            return $tokens->count();
        }
        $sent = 0;
        $access = $this->accessToken();
        foreach ($tokens as $t) {
            try {
                $res = Http::withToken($access)->timeout(8)->post('https://fcm.googleapis.com/v1/projects/'.config('services.fcm.project_id').'/messages:send',
                    ['message' => ['token' => $t, 'notification' => ['title' => $title, 'body' => $body], 'data' => $data ?: (object) []]]);
                if ($res->successful()) {
                    $sent++;
                } elseif (in_array($res->status(), [400, 404], true)) {
                    DeviceToken::where('token', $t)->delete(); // app was uninstalled
                }
            } catch (Throwable $e) {
                Log::warning('Push failed: '.$e->getMessage());
            }
        }

        return $sent;
    }

    public function configured(): bool
    {
        return config('services.fcm.project_id') && is_file((string) config('services.fcm.credentials'));
    }

    /** OAuth token from the service-account key (signed JWT → token), cached ~55 minutes. */
    private function accessToken(): string
    {
        return Cache::remember('fcm.access', 3300, function () {
            $sa = json_decode((string) file_get_contents(config('services.fcm.credentials')), true);
            $b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
            $now = time();
            $unsigned = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$b64(json_encode(['iss' => $sa['client_email'], 'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $now, 'exp' => $now + 3600]));
            openssl_sign($unsigned, $sig, $sa['private_key'], OPENSSL_ALGO_SHA256);

            return (string) Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', ['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $unsigned.'.'.$b64($sig)])->throw()->json('access_token');
        });
    }
}
