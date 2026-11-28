<?php

namespace App\Domain\Settings;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Every outside service Kuyoto talks to, configured from Superadmin → Integrations.
 * Values saved there are pushed into Laravel's config on every request (cheap: settings are cached),
 * so the owner never edits .env or code to add a key. Secrets are stored encrypted.
 * .env values still work as a fallback.
 *
 * Field: [setting key, label, type (string|secret|select|bool), config path(s) it fills, options/help]
 */
class Integrations
{
    public static function all(): array
    {
        return [
            'smtp' => ['name' => 'Email (SMTP)', 'icon' => 'envelope', 'cat' => 'Messages', 'help' => 'Gmail/Zoho/Hostinger/SES — any SMTP. Used for OTP, invoices, booking emails.',
                'fields' => [
                    ['int.smtp_host', 'SMTP host', 'string', ['mail.mailers.smtp.host'], 'e.g. smtp.zoho.in'],
                    ['int.smtp_port', 'Port', 'string', ['mail.mailers.smtp.port'], '587 (TLS) or 465 (SSL)'],
                    ['int.smtp_user', 'Username', 'string', ['mail.mailers.smtp.username']],
                    ['int.smtp_pass', 'Password / app password', 'secret', ['mail.mailers.smtp.password']],
                    ['int.smtp_scheme', 'Encryption', 'select', ['mail.mailers.smtp.scheme'], ['' => 'Auto', 'smtp' => 'TLS (587)', 'smtps' => 'SSL (465)']],
                    ['int.mail_from', 'From email', 'string', ['mail.from.address']],
                    ['int.mail_from_name', 'From name', 'string', ['mail.from.name']],
                ], 'on' => ['mail.default' => 'smtp'], 'ready' => 'int.smtp_host', 'test' => 'smtp'],

            'msg91' => ['name' => 'SMS OTP (MSG91)', 'icon' => 'message', 'cat' => 'Messages', 'help' => 'Login & phone-verification codes by SMS. Needs a DLT-approved OTP template.',
                'fields' => [
                    ['auth.sms_driver', 'Mode', 'select', ['kuyoto.sms_driver'], ['log' => 'Test mode (codes go to the log file)', 'msg91' => 'Live SMS']],
                    ['auth.msg91_key', 'Auth key', 'secret', ['services.msg91.key']],
                    ['auth.msg91_template', 'OTP template ID', 'string', ['services.msg91.template']],
                    ['int.msg91_sender', 'Sender ID', 'string', ['services.msg91.sender'], '6 letters, e.g. KUYOTO'],
                ], 'ready' => 'auth.msg91_key', 'test' => 'sms'],

            'whatsapp' => ['name' => 'WhatsApp Cloud API', 'icon' => 'whatsapp', 'brand' => true, 'cat' => 'Messages', 'help' => 'Meta Business → WhatsApp → API setup. Booking alerts on WhatsApp.',
                'fields' => [
                    ['int.wa_token', 'Permanent access token', 'secret', ['services.whatsapp.token']],
                    ['int.wa_phone_id', 'Phone number ID', 'string', ['services.whatsapp.phone_id']],
                    ['int.wa_verify', 'Webhook verify token', 'secret', ['services.whatsapp.verify_token'], 'Any secret word; paste the same in Meta'],
                ], 'ready' => 'int.wa_token', 'test' => 'whatsapp'],

            'razorpay' => ['name' => 'Razorpay', 'icon' => 'credit-card', 'cat' => 'Payments', 'help' => 'Dashboard → Account & Settings → API keys. Then choose it in Settings → Payments → Active gateway.',
                'fields' => [
                    ['int.rzp_key', 'Key ID', 'string', ['services.razorpay.key']],
                    ['int.rzp_secret', 'Key secret', 'secret', ['services.razorpay.secret']],
                    ['int.rzp_webhook', 'Webhook secret', 'secret', ['services.razorpay.webhook_secret']],
                ], 'ready' => 'int.rzp_key', 'test' => 'razorpay'],

            'cashfree' => ['name' => 'Cashfree', 'icon' => 'credit-card', 'cat' => 'Payments', 'help' => 'Developers → API keys (Payment Gateway).',
                'fields' => [
                    ['int.cf_app', 'App ID', 'string', ['services.cashfree.app_id']],
                    ['int.cf_secret', 'Secret key', 'secret', ['services.cashfree.secret']],
                    ['int.cf_webhook', 'Webhook secret', 'secret', ['services.cashfree.webhook_secret']],
                    ['int.cf_env', 'Environment', 'select', ['services.cashfree.env'], ['sandbox' => 'Sandbox (test)', 'production' => 'Production']],
                ], 'ready' => 'int.cf_app', 'test' => 'cashfree'],

            'upigateway' => ['name' => 'Own UPI Gateway', 'icon' => 'indian-rupee-sign', 'cat' => 'Payments', 'help' => 'Your self-hosted UPI gateway (no commission).',
                'fields' => [
                    ['payments.upi_gateway_url', 'Gateway address', 'string', ['services.upigateway.url']],
                    ['int.upi_key', 'API key', 'secret', ['services.upigateway.key']],
                    ['int.upi_secret', 'API secret', 'secret', ['services.upigateway.secret']],
                ], 'ready' => 'payments.upi_gateway_url', 'test' => 'upi'],

            'google' => ['name' => 'Google login', 'icon' => 'google', 'brand' => true, 'cat' => 'Login & security', 'help' => 'Cloud Console → Credentials → OAuth client (Web). Redirect URL: {app}/auth/google/callback',
                'fields' => [
                    ['auth.google_enabled', 'Show “Continue with Google”', 'bool', []],
                    ['auth.google_client_id', 'Client ID', 'string', ['services.google.client_id']],
                    ['auth.google_client_secret', 'Client secret', 'secret', ['services.google.client_secret']],
                ], 'ready' => 'auth.google_client_id'],

            'turnstile' => ['name' => 'Cloudflare Turnstile (bot check)', 'icon' => 'robot', 'cat' => 'Login & security', 'help' => 'Free invisible CAPTCHA. dash.cloudflare.com → Turnstile → Add site. Stops bots on sign-up, login, booking.',
                'fields' => [
                    ['int.turnstile_site', 'Site key', 'string', ['services.turnstile.site_key']],
                    ['int.turnstile_secret', 'Secret key', 'secret', ['services.turnstile.secret']],
                    ['security.captcha', 'Use it on sign-up / login / booking', 'bool', []],
                ], 'ready' => 'int.turnstile_site'],

            'maps' => ['name' => 'Google Maps', 'icon' => 'map-location-dot', 'cat' => 'Location', 'help' => 'Optional. Turns typed addresses into map pins and fills city coordinates. Restrict the key to your domain.',
                'fields' => [['int.maps_key', 'API key', 'secret', ['services.google_maps.key']]], 'ready' => 'int.maps_key', 'test' => 'maps'],

            'ai' => ['name' => 'AI (brief helper, matching, captions)', 'icon' => 'wand-magic-sparkles', 'cat' => 'AI', 'help' => 'Any OpenAI-compatible API: OpenAI, Groq, Together, OpenRouter, Gemini (OpenAI endpoint)…',
                'fields' => [
                    ['int.ai_base', 'API base URL', 'string', ['services.ai.base_url'], 'e.g. https://api.openai.com/v1'],
                    ['int.ai_key', 'API key', 'secret', ['services.ai.key']],
                    ['int.ai_model', 'Model', 'string', ['services.ai.model'], 'e.g. gpt-4o-mini'],
                ], 'ready' => 'int.ai_key', 'test' => 'ai'],

            'vision' => ['name' => 'Photo text check (server OCR)', 'icon' => 'eye', 'cat' => 'AI', 'help' => 'Optional second check on the server. Google Vision key, or install Tesseract on the server and choose it.',
                'fields' => [
                    ['int.ocr_driver', 'Driver', 'select', ['kuyoto.ocr_driver'], ['' => 'Off (browser check only)', 'tesseract' => 'Tesseract (installed on server)', 'google' => 'Google Vision']],
                    ['int.vision_key', 'Google Vision key', 'secret', ['services.google_vision.key']],
                ], 'ready' => 'int.ocr_driver'],

            's3' => ['name' => 'Cloud storage (S3 / R2 / Spaces)', 'icon' => 'cloud', 'cat' => 'Storage', 'help' => 'Optional. Keep photos on Cloudflare R2 / AWS S3 / DO Spaces instead of the server disk. Copy old files before switching.',
                'fields' => [
                    ['int.s3_key', 'Access key', 'string', ['filesystems.disks.s3.key']],
                    ['int.s3_secret', 'Secret', 'secret', ['filesystems.disks.s3.secret']],
                    ['int.s3_region', 'Region', 'string', ['filesystems.disks.s3.region'], 'auto for R2'],
                    ['int.s3_bucket', 'Bucket', 'string', ['filesystems.disks.s3.bucket']],
                    ['int.s3_endpoint', 'Endpoint', 'string', ['filesystems.disks.s3.endpoint'], 'R2: https://<account>.r2.cloudflarestorage.com'],
                    ['int.s3_url', 'Public URL (CDN)', 'string', ['filesystems.disks.s3.url', 'kuyoto.media_url']],
                    ['int.s3_use', 'Store new uploads here', 'bool', []],
                ], 'ready' => 'int.s3_bucket', 'test' => 's3'],

            'analytics' => ['name' => 'Google Analytics & Meta Pixel', 'icon' => 'chart-line', 'cat' => 'Marketing', 'help' => 'Measurement ID (G-XXXX) and Pixel ID. Loaded only on the public website.',
                'fields' => [
                    ['int.ga4', 'GA4 measurement ID', 'string', []],
                    ['int.meta_pixel', 'Meta Pixel ID', 'string', []],
                ], 'ready' => 'int.ga4'],

            'social' => ['name' => 'Instagram / YouTube data', 'icon' => 'chart-simple', 'cat' => 'Marketing', 'help' => 'Optional. Lets Kuyoto refresh follower counts.',
                'fields' => [
                    ['int.youtube_key', 'YouTube Data API key', 'secret', ['services.youtube.key']],
                    ['int.ig_token', 'Instagram Graph token', 'secret', ['services.instagram.token']],
                    ['int.ig_user', 'Instagram business user ID', 'string', ['services.instagram.user_id']],
                ], 'ready' => 'int.youtube_key'],

            'fcm' => ['name' => 'Mobile app push (Firebase)', 'icon' => 'mobile-screen', 'cat' => 'Messages', 'help' => 'For the future Flutter app. Project ID + service-account JSON.',
                'fields' => [
                    ['int.fcm_project', 'Project ID', 'string', ['services.fcm.project_id']],
                    ['int.fcm_json', 'Service account JSON', 'secret', ['services.fcm.credentials']],
                ], 'ready' => 'int.fcm_project'],

            'kyc' => ['name' => 'KYC / PAN check API', 'icon' => 'id-card', 'cat' => 'Login & security', 'help' => 'Optional automatic PAN / Aadhaar check provider.',
                'fields' => [
                    ['int.kyc_url', 'API URL', 'string', ['services.kyc.url']],
                    ['int.kyc_key', 'API key', 'secret', ['services.kyc.key']],
                ], 'ready' => 'int.kyc_url'],
        ];
    }

    /** Push saved values into config. Called once per request from AppServiceProvider. */
    public static function apply(): void
    {
        try {
            foreach (self::all() as $id => $i) {
                $any = false;
                foreach ($i['fields'] as $f) {
                    $v = setting($f[0]);
                    if ($v === null || $v === '' || $f[2] === 'bool') {
                        continue;
                    }
                    $any = true;
                    foreach ($f[3] as $path) {
                        config([$path => $id === 'smtp' && $path === 'mail.mailers.smtp.port' ? (int) $v : $v]);
                    }
                }
                if ($any && ! empty($i['on'])) {
                    foreach ($i['on'] as $k => $v) {
                        config([$k => $v]);
                    }
                }
            }
            if (setting('int.s3_use') && setting('int.s3_bucket')) {
                config(['kuyoto.media_disk' => 's3']);
            }
        } catch (Throwable) {
            // DB not migrated yet (fresh install) — use .env only.
        }
    }

    public static function status(string $id): string
    {
        $i = self::all()[$id] ?? null;

        return $i && setting($i['ready']) ? 'set' : 'empty';
    }

    /** Save a group of fields (blank secret = keep). */
    public static function save(string $id, array $data): void
    {
        $i = self::all()[$id];
        $settings = app(Settings::class);
        foreach ($i['fields'] as $f) {
            [$key, $label, $type] = $f;
            if (! array_key_exists($key, $data)) {
                continue;
            }
            $v = $data[$key];
            if ($type === 'secret' && ($v === null || $v === '')) {
                continue;
            }
            [$g, $k] = explode('.', $key, 2);
            $row = Setting::firstOrNew(['group' => $g, 'key' => $k]);
            if (! $row->exists) {
                $row->fill(['type' => $type === 'select' ? 'select' : $type, 'label' => $label, 'help' => $i['name'], 'sort' => 950]);
            }
            $row->type = $type === 'select' ? 'select' : $type;
            $row->value = SettingCaster::store($type === 'bool' ? (bool) $v : (string) $v, $row->type);
            $row->save();
        }
        $settings->flush();
    }

    /** "Test connection" — returns [ok, message]. Never throws. */
    public static function test(string $id, array $opts = []): array
    {
        self::apply();
        try {
            return match ((self::all()[$id]['test'] ?? null)) {
                'smtp' => self::testSmtp($opts['to'] ?? null),
                'sms' => self::testSms($opts['to'] ?? null),
                'whatsapp' => self::ok(Http::withToken((string) config('services.whatsapp.token'))->timeout(10)->get('https://graph.facebook.com/v20.0/'.config('services.whatsapp.phone_id'))),
                'razorpay' => self::ok(Http::withBasicAuth((string) config('services.razorpay.key'), (string) config('services.razorpay.secret'))->timeout(10)->get('https://api.razorpay.com/v1/payments', ['count' => 1])),
                'cashfree' => self::ok(Http::withHeaders(['x-client-id' => (string) config('services.cashfree.app_id'), 'x-client-secret' => (string) config('services.cashfree.secret'), 'x-api-version' => '2023-08-01'])
                    ->timeout(10)->get((config('services.cashfree.env') === 'production' ? 'https://api.cashfree.com' : 'https://sandbox.cashfree.com').'/pg/orders/kuyoto-connection-test'), [404]),
                'upi' => self::ok(Http::timeout(10)->get(rtrim((string) config('services.upigateway.url'), '/')), [200, 301, 302, 401, 404]),
                'maps' => self::ok(Http::timeout(10)->get('https://maps.googleapis.com/maps/api/geocode/json', ['address' => 'Lucknow', 'key' => config('services.google_maps.key')]), [], fn ($r) => ($r->json('status') === 'OK')),
                'ai' => self::ok(Http::withToken((string) config('services.ai.key'))->timeout(20)->post(rtrim((string) config('services.ai.base_url'), '/').'/chat/completions',
                    ['model' => config('services.ai.model'), 'messages' => [['role' => 'user', 'content' => 'Reply with OK']], 'max_tokens' => 5])),
                's3' => self::testS3(),
                default => [true, 'Saved. This one has no live test — try it on the website.'],
            };
        } catch (Throwable $e) {
            return [false, mb_substr($e->getMessage(), 0, 300)];
        }
    }

    private static function ok($res, array $alsoOk = [], ?callable $check = null): array
    {
        $good = ($res->successful() || in_array($res->status(), $alsoOk, true)) && (! $check || $check($res));

        return [$good, $good ? 'Connected' : 'Failed (HTTP '.$res->status().'): '.mb_substr((string) $res->body(), 0, 200)];
    }

    private static function testSmtp(?string $to): array
    {
        $to = $to ?: (string) setting('site.support_email');
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return [false, 'Enter an email to send the test to.'];
        }
        Mail::mailer('smtp')->raw('This is a test email from Kuyoto. Your SMTP settings work.', fn ($m) => $m->to($to)->subject('Kuyoto SMTP test'));

        return [true, "Test email sent to $to"];
    }

    private static function testSms(?string $to): array
    {
        $digits = preg_replace('/\D/', '', (string) $to);
        if (! preg_match('/^[6-9]\d{9}$/', $digits)) {
            return [false, 'Enter a 10-digit mobile number to receive a test code.'];
        }
        $sms = app(\App\Domain\Notify\Sms::class);
        if (! $sms->configured()) {
            return [false, 'Mode is “Test mode” or the auth key is empty.'];
        }
        $sms->otp($digits, '123456', 'Kuyoto test code 123456');

        return [true, "Test SMS sent to $digits"];
    }

    private static function testS3(): array
    {
        $d = Storage::build(config('filesystems.disks.s3'));
        $d->put('kuyoto-test.txt', 'ok');
        $d->delete('kuyoto-test.txt');

        return [true, 'Uploaded and deleted a test file'];
    }
}
