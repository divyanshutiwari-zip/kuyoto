<?php

namespace App\Domain\Notify;

use App\Models\NotificationTemplate;
use App\Notifications\TemplatedNotification;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * One entry point for every event notification. Copy lives in Superadmin → Templates
 * (per event × channel × language). Channels: in-app (database) always, email, WhatsApp, push.
 */
class Notifier
{
    public function send(object $to, string $event, array $vars = []): void
    {
        try {
            $locale = $to->locale ?? 'en';
            $vars += ['name' => explode(' ', trim((string) ($to->name ?? '')))[0]];
            $tpl = fn (string $ch) => NotificationTemplate::where('key', $event)->where('channel', $ch)->whereIn('locale', [$locale, 'en'])->where('is_active', true)
                ->orderByRaw('CASE WHEN locale = ? THEN 0 ELSE 1 END', [$locale])->first();
            // Unknown {placeholders} are removed so people never see raw template code.
            $render = fn (?NotificationTemplate $t, string $field) => $t ? trim(preg_replace(['/\{[a-z_]+\}/', '/\s{2,}/', '/^[\s:·—-]+|[\s:·—-]+$/u'], ['', ' ', ''], strtr((string) $t->{$field}, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => is_scalar($v) ? (string) $v : ''])->all()))) : null;

            $inapp = $tpl('push') ?? $tpl('email');
            $title = $render($inapp, 'subject') ?? __('ui.notify.'.$event);
            $text = $render($inapp, 'body') ?? '';
            $n = new TemplatedNotification($event, $title, $text, $vars, ($t = $tpl('email')) ? ['subject' => $render($t, 'subject'), 'body' => $render($t, 'body')] : null);
            // In-app bell: written right now (works even when no queue worker is running).
            $to->notifyNow($n, ['database']);
            app(Pulse::class)->bump($to);
            // Email goes through the queue (or right away on QUEUE_CONNECTION=sync).
            if ($n->mailWanted($to)) {
                $to->notify($n->mailOnly());
            }
            $prefsAll = (array) ($to->dashboard_prefs['notify'] ?? []);
            if (($prefsAll['push'] ?? true) && ! in_array($event, (array) setting('push.muted_events', []), true)) {
                $url = isset($vars['url']) && is_string($vars['url']) ? $vars['url'] : null;
                dispatch(fn () => app(WebPush::class)->send($to, $title, $text, $url, ['tag' => $event]))->afterResponse();
            }

            if (feature('mobile_push')) {
                dispatch(fn () => app(Push::class)->send($to, $title, $text, ['event' => $event] + array_filter($vars, 'is_scalar')))->afterResponse();
            }
            $prefs = (array) ($to->dashboard_prefs['notify'] ?? []);
            if (($wa = $tpl('whatsapp')) && ! empty($to->phone) && ($prefs['whatsapp'] ?? true)) {
                dispatch(fn () => app(Sms::class)->whatsapp($to->phone, $wa->subject ?: $event, $vars))->afterResponse();
            }
        } catch (Throwable $e) {
            Log::warning("Notify {$event} failed: ".$e->getMessage());
        }
    }
}
