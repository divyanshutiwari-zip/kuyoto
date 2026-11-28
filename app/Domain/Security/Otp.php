<?php

namespace App\Domain\Security;

use App\Domain\Notify\Sms;
use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** 6-digit OTP for phone/email verification & login. Hashed at rest, attempt-limited, expiring. */
class Otp
{
    public function send(string $identifier, string $purpose, string $channel): void
    {
        $key = 'otp-send:'.$identifier;
        if (RateLimiter::tooManyAttempts($key, (int) setting('security.otp_per_hour', 5))) {
            throw ValidationException::withMessages(['otp' => __('ui.auth.otp_too_many')]);
        }
        RateLimiter::hit($key, 3600);
        $code = (string) random_int(100000, 999999);
        OtpCode::where('identifier', $identifier)->where('purpose', $purpose)->whereNull('used_at')->delete();
        OtpCode::create(['identifier' => $identifier, 'purpose' => $purpose, 'code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes((int) setting('security.otp_minutes', 10))]);
        $text = __('ui.auth.otp_message', ['code' => $code, 'app' => setting('site.name', 'Kuyoto')]);
        if ($channel === 'phone') {
            app(Sms::class)->otp($identifier, $code, $text);
        } else {
            Mail::raw($text, fn ($m) => $m->to($identifier)->subject(__('ui.auth.otp_subject')));
        }
    }

    public function verify(string $identifier, string $purpose, string $code): bool
    {
        $otp = OtpCode::where('identifier', $identifier)->where('purpose', $purpose)->whereNull('used_at')->where('expires_at', '>', now())->latest('id')->first();
        if (! $otp || $otp->attempts >= 5) {
            return false;
        }
        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');

            return false;
        }
        $otp->update(['used_at' => now()]);

        return true;
    }
}
