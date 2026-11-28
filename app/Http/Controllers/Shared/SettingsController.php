<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Influencer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Account settings shared by both apps: security, notifications, appearance, privacy (DPDP export/delete). */
class SettingsController extends Controller
{
    use ResolvesActor;

    public function index(Request $r, ?string $tab = null)
    {
        $me = $this->actor($r);
        $prefs = (array) ($me->dashboard_prefs ?? []);

        return Inertia::render('App/Settings', [
            'tab' => $tab ?? 'profile', 'area' => $this->area($r),
            'me' => ['name' => $me->name, 'email' => $me->email, 'phone' => $me->phone, 'email_verified' => (bool) $me->email_verified_at, 'phone_verified' => (bool) $me->phone_verified_at,
                'locale' => $me->locale, 'theme' => $me->theme, 'accent' => $me->accent, 'google' => (bool) $me->google_id,
                'business_name' => $me->business_name ?? null, 'brand_type' => $me->brand_type ?? null, 'website' => $me->website ?? null, 'gstin' => $me->gstin ?? null, 'logo' => method_exists($me, 'logoUrl') ? $me->logoUrl() : null,
                'city_id' => $me->city_id, 'city' => $me->city?->name],
            'notify' => array_replace(['email' => true, 'whatsapp' => true, 'push' => true, 'interest' => true, 'marketing' => (bool) ($me->marketing_consent ?? false)], (array) ($prefs['notify'] ?? [])),
            'interests' => fn () => app(\App\Domain\Growth\Interests::class)->labels($me),
            'sessions' => config('session.driver') === 'database' ? DB::table('sessions')->where('user_id', $me->id)->orderByDesc('last_activity')->limit(10)->get(['id', 'ip_address', 'user_agent', 'last_activity'])
                ->map(fn ($s) => ['current' => $s->id === $r->session()->getId(), 'ip' => $s->ip_address, 'agent' => Str::limit((string) $s->user_agent, 80), 'at' => \Illuminate\Support\Carbon::createFromTimestamp($s->last_activity)->diffForHumans()]) : [],
            'accents' => (array) setting('appearance.user_accents', ['#5BE584', '#FF6B6B', '#7C5CFF', '#FFB020', '#22C3EE', '#FF5FA2']),
            'locales' => config('kuyoto.locales'),
        ]);
    }

    public function password(Request $r)
    {
        $me = $this->actor($r);
        $d = $r->validate(['current_password' => $me->google_id && ! $r->filled('current_password') ? 'nullable' : 'required|string', 'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()]]);
        if (! empty($d['current_password']) && ! Hash::check($d['current_password'], $me->password)) {
            throw ValidationException::withMessages(['current_password' => __('ui.settings.wrong_password')]);
        }
        $me->forceFill(['password' => $d['password']])->save();
        Auth::guard($this->area($r) === 'creator' ? 'influencer' : 'web')->logoutOtherDevices($d['password']);

        return $this->ok(__('ui.settings.password_changed'));
    }

    public function preferences(Request $r)
    {
        $me = $this->actor($r);
        $d = $r->validate(['locale' => 'nullable|in:'.implode(',', array_keys(config('kuyoto.locales'))), 'theme' => 'nullable|in:light,dark,system', 'accent' => 'nullable|regex:/^#[0-9a-fA-F]{6}$/',
            'notify' => 'nullable|array', 'notify.email' => 'boolean', 'notify.whatsapp' => 'boolean', 'notify.push' => 'boolean', 'notify.marketing' => 'boolean', 'notify.interest' => 'boolean']);
        $me->fill(array_filter(['locale' => $d['locale'] ?? null, 'theme' => $d['theme'] ?? null]));
        if (array_key_exists('accent', $d)) {
            $me->accent = $d['accent'];
        }
        if (isset($d['notify'])) {
            $me->dashboard_prefs = array_replace((array) $me->dashboard_prefs, ['notify' => array_replace((array) ($me->dashboard_prefs['notify'] ?? []), $d['notify'])]);
            if (! $me instanceof Influencer && array_key_exists('marketing', $d['notify'])) {
                $me->marketing_consent = (bool) $d['notify']['marketing'];
            }
        }
        $me->save();
        if (! empty($d['locale'])) {
            $r->session()->put('locale', $d['locale']);
        }

        return back()->with('success', __('ui.settings.saved'))->withCookie(cookie('kuyoto_theme', $me->theme, 60 * 24 * 365, null, null, null, false));
    }

    public function logoutOthers(Request $r)
    {
        $r->validate(['password' => 'required|string']);
        $me = $this->actor($r);
        abort_unless(Hash::check($r->input('password'), $me->password), 422, __('ui.settings.wrong_password'));
        Auth::guard($this->area($r) === 'creator' ? 'influencer' : 'web')->logoutOtherDevices($r->input('password'));

        return $this->ok(__('ui.settings.logged_out_others'));
    }

    /** DPDP Act: download your data. */
    public function export(Request $r)
    {
        $me = $this->actor($r);
        $data = ['account' => collect($me->toArray())->except(['password', 'remember_token'])->all(), 'exported_at' => now()->toIso8601String(),
            'bookings' => $me->bookings()->get(['public_id', 'title', 'state', 'quoted_rate', 'created_at'])->toArray(),
            'verifications' => $me->verificationsList()->get(['type', 'status', 'created_at'])->toArray()];
        if ($me instanceof Influencer) {
            $data += ['socials' => $me->socialAccounts()->get(['platform', 'handle', 'followers_count'])->toArray(), 'rates' => $me->rateCards()->get(['deliverable', 'rate'])->toArray(),
                'portfolio' => $me->portfolios()->get(['url', 'caption'])->toArray(), 'payouts' => $me->payouts()->get(['public_id', 'amount', 'status', 'created_at'])->toArray()];
        }

        return response()->streamDownload(fn () => print (json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)), 'kuyoto-my-data.json', ['Content-Type' => 'application/json']);
    }

    /** DPDP Act: delete account (anonymised; financial records kept as required by law). */
    public function destroy(Request $r)
    {
        $me = $this->actor($r);
        $r->validate(['confirm' => 'required|in:DELETE', 'password' => $me->google_id ? 'nullable' : 'required|string']);
        if (! $me->google_id && ! Hash::check((string) $r->input('password'), $me->password)) {
            throw ValidationException::withMessages(['password' => __('ui.settings.wrong_password')]);
        }
        $open = $me->bookings()->whereIn('state', \App\Domain\Booking\BookingStateMachine::PAID_STATES)->whereNotIn('state', ['completed', 'payout_released'])->exists();
        if ($open) {
            throw ValidationException::withMessages(['confirm' => __('ui.settings.open_bookings')]);
        }
        DB::transaction(function () use ($me) {
            $anon = 'deleted-'.Str::lower(Str::random(10));
            $me->forceFill(['name' => 'Deleted user', 'email' => $anon.'@deleted.invalid', 'phone' => null, 'google_id' => null, 'status' => 'deleted', 'password' => Str::random(40)]
                + ($me instanceof Influencer ? ['username' => $anon, 'bio' => null, 'face_photo_path' => null, 'cover_path' => null] : ['business_name' => null, 'logo_path' => null, 'gstin' => null]))->save();
            $me->delete();
        });
        Auth::guard($this->area($r) === 'creator' ? 'influencer' : 'web')->logout();
        $r->session()->invalidate();

        return redirect('/')->with('success', __('ui.settings.deleted'));
    }
}
