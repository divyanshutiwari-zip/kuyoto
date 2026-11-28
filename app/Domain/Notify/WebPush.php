<?php

namespace App\Domain\Notify;

use App\Domain\Settings\Settings;
use App\Models\PushSubscription;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Browser push notifications (the ones that pop up even when Kuyoto is closed) — pure PHP, no extra packages.
 * Standards: VAPID (RFC 8292) + aes128gcm message encryption (RFC 8188 / RFC 8291).
 * Keys are created automatically the first time and stored (encrypted) in Settings → Browser notifications.
 * Works in Chrome, Edge, Firefox, Samsung Internet, and Safari 16.4+ (iPhone: after "Add to Home Screen").
 */
class WebPush
{
    private const P256_SPKI_PREFIX = '3059301306072a8648ce3d020106082a8648ce3d030107034200';

    public function enabled(): bool
    {
        return (bool) setting('push.enabled', true) && function_exists('openssl_pkey_derive');
    }

    /** Public key the browser needs to subscribe (base64url, uncompressed P-256 point). */
    public function publicKey(): ?string
    {
        if (! $this->enabled()) {
            return null;
        }
        $this->ensureKeys();

        return (string) setting('push.vapid_public');
    }

    /** Sends to every browser the person has turned notifications on in. Returns how many were accepted. */
    public function send(object $to, string $title, string $body, ?string $url = null, array $extra = []): int
    {
        if (! $this->enabled()) {
            return 0;
        }
        $subs = PushSubscription::where('subscriber_type', $to->getMorphClass())->where('subscriber_id', $to->getKey())->get();
        if ($subs->isEmpty()) {
            return 0;
        }
        $payload = json_encode(['title' => $title, 'body' => $body, 'url' => $url ?: '/', 'tag' => $extra['tag'] ?? null, 'icon' => '/android-chrome-192.png'] + $extra, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $ok = 0;
        foreach ($subs as $s) {
            try {
                $res = $this->deliver($s->endpoint, (array) $s->keys, $payload, (int) setting('push.ttl_seconds', 86400));
                if ($res >= 200 && $res < 300) {
                    $ok++;
                    $s->forceFill(['updated_at' => now()])->saveQuietly();
                } elseif (in_array($res, [404, 410], true)) {
                    $s->delete(); // browser unsubscribed / expired
                }
            } catch (Throwable $e) {
                Log::info('[webpush] '.$e->getMessage());
            }
        }

        return $ok;
    }

    /** Returns HTTP status from the push service. */
    public function deliver(string $endpoint, array $keys, string $payload, int $ttl = 86400): int
    {
        $p = parse_url($endpoint);
        if (($p['scheme'] ?? '') !== 'https' || empty($p['host'])) {
            throw new RuntimeException('Invalid push endpoint');
        }
        $body = $this->encrypt($payload, self::b64d((string) ($keys['p256dh'] ?? '')), self::b64d((string) ($keys['auth'] ?? '')));
        $jwt = $this->vapidJwt($p['scheme'].'://'.$p['host']);
        $res = Http::timeout(8)->withHeaders([
            'TTL' => (string) $ttl, 'Urgency' => 'high', 'Content-Encoding' => 'aes128gcm',
            'Authorization' => 'vapid t='.$jwt.', k='.setting('push.vapid_public'),
        ])->withBody($body, 'application/octet-stream')->post($endpoint);

        return $res->status();
    }

    /** RFC 8291 aes128gcm body: salt(16) | rs(4) | idlen(1) | keyid(as_public, 65) | ciphertext. */
    public function encrypt(string $payload, string $uaPublic, string $authSecret, ?string $salt = null, $asKey = null): string
    {
        if (strlen($uaPublic) !== 65 || strlen($authSecret) < 16) {
            throw new RuntimeException('Bad subscription keys');
        }
        $asKey ??= openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $asPublic = self::rawPublic($asKey);
        $shared = openssl_pkey_derive(self::publicPem($uaPublic), $asKey, 32);
        if ($shared === false) {
            throw new RuntimeException('ECDH failed');
        }
        $shared = str_pad($shared, 32, "\0", STR_PAD_LEFT);
        $salt ??= random_bytes(16);

        $prkKey = hash_hmac('sha256', $shared, $authSecret, true);
        $ikm = hash_hmac('sha256', "WebPush: info\0".$uaPublic.$asPublic."\x01", $prkKey, true);
        $prk = hash_hmac('sha256', $ikm, $salt, true);
        $cek = substr(hash_hmac('sha256', "Content-Encoding: aes128gcm\0\x01", $prk, true), 0, 16);
        $nonce = substr(hash_hmac('sha256', "Content-Encoding: nonce\0\x01", $prk, true), 0, 12);

        $tag = '';
        $cipher = openssl_encrypt($payload."\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        if ($cipher === false) {
            throw new RuntimeException('Encryption failed');
        }

        return $salt.pack('N', 4096).chr(65).$asPublic.$cipher.$tag;
    }

    /** ES256 JWT for the push service (valid 12h). */
    public function vapidJwt(string $audience): string
    {
        $this->ensureKeys();
        $h = self::b64e(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $c = self::b64e(json_encode(['aud' => $audience, 'exp' => time() + 12 * 3600, 'sub' => 'mailto:'.(setting('site.support_email') ?: 'support@kuyoto.in')], JSON_UNESCAPED_SLASHES));
        $key = openssl_pkey_get_private((string) setting('push.vapid_private'));
        if (! $key || ! openssl_sign("$h.$c", $der, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('VAPID signing failed');
        }

        return "$h.$c.".self::b64e(self::derToRaw($der));
    }

    /** Creates the VAPID key pair once and stores it in Settings (private key encrypted). */
    public function ensureKeys(): void
    {
        if (setting('push.vapid_public') && setting('push.vapid_private')) {
            return;
        }
        $k = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        openssl_pkey_export($k, $pem);
        $pub = self::b64e(self::rawPublic($k));
        foreach (['vapid_public' => [$pub, 'string', 'Public key (auto)'], 'vapid_private' => [$pem, 'secret', 'Private key (auto, encrypted)']] as $key => [$val, $type, $label]) {
            $row = Setting::firstOrNew(['group' => 'push', 'key' => $key]);
            $row->fill(['type' => $type, 'label' => $label, 'help' => 'Auto-generated. Change only if you know why — every browser has to subscribe again.', 'sort' => 900]);
            $row->value = \App\Domain\Settings\SettingCaster::store($val, $type);
            $row->save();
        }
        app(Settings::class)->flush();
    }

    // ---------- helpers ----------

    public static function rawPublic($key): string
    {
        $d = openssl_pkey_get_details($key);

        return "\x04".str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT).str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);
    }

    public static function publicPem(string $raw)
    {
        $der = hex2bin(self::P256_SPKI_PREFIX).$raw;

        return openssl_pkey_get_public("-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END PUBLIC KEY-----\n");
    }

    private static function derToRaw(string $der): string
    {
        $pos = 2;
        if (ord($der[1]) & 0x80) {
            $pos += ord($der[1]) & 0x7F;
        }
        $parts = [];
        for ($i = 0; $i < 2; $i++) {
            $len = ord($der[$pos + 1]);
            $int = substr($der, $pos + 2, $len);
            $parts[] = str_pad(ltrim($int, "\0"), 32, "\0", STR_PAD_LEFT);
            $pos += 2 + $len;
        }

        return $parts[0].$parts[1];
    }

    public static function b64e(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    public static function b64d(string $s): string
    {
        return (string) base64_decode(strtr($s, '-_', '+/').str_repeat('=', (4 - strlen($s) % 4) % 4));
    }
}
