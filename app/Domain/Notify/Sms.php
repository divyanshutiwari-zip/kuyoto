<?php

namespace App\Domain\Notify;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** SMS/WhatsApp gateway. Drivers: log (dev) | msg91. WhatsApp: log | cloud (Meta Cloud API). */
class Sms
{
    /** MSG91 keys can be saved in Superadmin → Settings → Login & sign-up (they win over .env). */
    public function configured(): bool
    {
        return $this->key() !== '' && (setting('auth.sms_driver') ?: config('kuyoto.sms_driver')) === 'msg91';
    }

    private function key(): string
    {
        return (string) (setting('auth.msg91_key') ?: config('services.msg91.key'));
    }

    public function otp(string $phone, string $code, string $text): void
    {
        if (! $this->configured()) {
            Log::channel('single')->info("[SMS to {$phone}] {$text}");

            return;
        }
        Http::withHeaders(['authkey' => $this->key()])->timeout(10)->post('https://control.msg91.com/api/v5/otp', [
            'template_id' => setting('auth.msg91_template') ?: config('services.msg91.template'), 'mobile' => '91'.$phone, 'otp' => $code,
        ])->throw();
    }

    public function whatsapp(string $phone, string $template, array $vars = []): void
    {
        if (config('kuyoto.whatsapp_driver') !== 'cloud' || ! config('services.whatsapp.token')) {
            Log::channel('single')->info("[WhatsApp to {$phone}] {$template} ".json_encode($vars, JSON_UNESCAPED_UNICODE));

            return;
        }
        Http::withToken(config('services.whatsapp.token'))->timeout(10)->post('https://graph.facebook.com/v20.0/'.config('services.whatsapp.phone_id').'/messages', [
            'messaging_product' => 'whatsapp', 'to' => '91'.$phone, 'type' => 'template',
            'template' => ['name' => $template, 'language' => ['code' => 'en'], 'components' => [['type' => 'body', 'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => (string) $v], array_values($vars))]]],
        ]);
    }

    /** Free-form WhatsApp text (allowed inside the 24-hour window after the person messages us). */
    public function text(string $phone, string $body): void
    {
        if (config('kuyoto.whatsapp_driver') !== 'cloud' || ! config('services.whatsapp.token')) {
            Log::channel('single')->info("[WhatsApp text to {$phone}] {$body}");

            return;
        }
        Http::withToken(config('services.whatsapp.token'))->timeout(10)->post('https://graph.facebook.com/v20.0/'.config('services.whatsapp.phone_id').'/messages',
            ['messaging_product' => 'whatsapp', 'to' => '91'.$phone, 'type' => 'text', 'text' => ['body' => $body]]);
    }
}
