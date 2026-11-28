<?php

namespace App\Http\Controllers\Web;

use App\Domain\Booking\BookingService;
use App\Domain\Notify\Sms;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Influencer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * WhatsApp replies. A creator can answer a booking request from WhatsApp itself:
 *   ACCEPT [booking code] · REJECT [booking code] · STATUS · HELP   (Hindi words HAAN / NAHI also work)
 * Meta calls this address; set it in the Meta app as the webhook URL with WHATSAPP_VERIFY_TOKEN.
 */
class WhatsAppController extends Controller
{
    public function verify(Request $r)
    {
        $want = (string) config('services.whatsapp.verify_token');
        abort_unless($want !== '' && hash_equals($want, (string) $r->query('hub_verify_token')), 403);

        return response((string) $r->query('hub_challenge'), 200)->header('Content-Type', 'text/plain');
    }

    public function receive(Request $r, BookingService $bookings, Sms $sms)
    {
        $secret = (string) config('services.whatsapp.app_secret');
        if ($secret !== '') {
            abort_unless(hash_equals('sha256='.hash_hmac('sha256', $r->getContent(), $secret), (string) $r->header('X-Hub-Signature-256')), 403);
        } else {
            abort_if(app()->environment('production'), 403, 'WHATSAPP_APP_SECRET is not set.');
        }
        foreach ((array) $r->input('entry', []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                foreach ((array) ($change['value']['messages'] ?? []) as $m) {
                    if (($m['type'] ?? '') !== 'text' || empty($m['id']) || ! Cache::add('wa.msg.'.$m['id'], 1, 86400)) {
                        continue; // not text, or Meta re-sent the same message
                    }
                    $phone = substr(preg_replace('/\D/', '', (string) ($m['from'] ?? '')), -10);
                    $reply = $this->handle($phone, trim((string) ($m['text']['body'] ?? '')), $bookings);
                    if ($reply && strlen($phone) === 10) {
                        $sms->text($phone, $reply);
                    }
                }
            }
        }

        return response()->json(['ok' => true]);
    }

    public function handle(string $phone, string $text, BookingService $bookings): ?string
    {
        if (strlen($phone) !== 10) {
            return null;
        }
        [$word, $code] = array_pad(preg_split('/\s+/', strtoupper($text), 2), 2, null);
        $word = ['HAAN' => 'ACCEPT', 'HA' => 'ACCEPT', 'YES' => 'ACCEPT', 'OK' => 'ACCEPT', 'NAHI' => 'REJECT', 'NO' => 'REJECT', 'NA' => 'REJECT'][$word] ?? $word;
        $creator = Influencer::where('phone', $phone)->whereNotNull('phone_verified_at')->where('status', 'active')->first();
        if (! $creator) {
            $brand = User::where('phone', $phone)->whereNotNull('phone_verified_at')->first();
            if ($brand && $word === 'STATUS') {
                $n = Booking::where('user_id', $brand->id)->where('state', 'accepted')->count();

                return __('ui.wa.brand_status', ['n' => $n, 'url' => url('/app/bookings')]);
            }

            return __('ui.wa.unknown', ['url' => url('/')]);
        }
        app()->setLocale($creator->locale ?: 'en');
        $pending = Booking::with('user')->where('influencer_id', $creator->id)->where('state', 'requested')->latest();
        if ($word === 'STATUS') {
            return __('ui.wa.status', ['n' => (clone $pending)->count(), 'active' => Booking::where('influencer_id', $creator->id)->whereIn('state', ['paid', 'in_progress', 'revision_requested'])->count(), 'url' => url('/creator/bookings')]);
        }
        if (! in_array($word, ['ACCEPT', 'REJECT'], true)) {
            return __('ui.wa.help');
        }
        $b = $code ? (clone $pending)->where('public_id', strtoupper(trim($code)))->first() : null;
        if (! $b && ! $code) {
            if ((clone $pending)->count() > 1) {
                return __('ui.wa.which', ['list' => (clone $pending)->limit(5)->get()->map(fn ($x) => $x->public_id.' — '.($x->user?->business_name ?: $x->user?->name))->implode("\n"), 'word' => $word]);
            }
            $b = $pending->first();
        }
        if (! $b) {
            return __('ui.wa.none');
        }
        try {
            $word === 'ACCEPT' ? $bookings->accept($creator, $b) : $bookings->reject($creator, $b, 'Declined on WhatsApp');
        } catch (Throwable $e) {
            return __('ui.wa.failed', ['url' => url('/creator/bookings')]);
        }

        return __($word === 'ACCEPT' ? 'ui.wa.accepted' : 'ui.wa.rejected', ['code' => $b->public_id, 'brand' => $b->user?->business_name ?: $b->user?->name]);
    }
}
