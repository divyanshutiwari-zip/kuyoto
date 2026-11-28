<?php

namespace App\Http\Controllers\Shared;

use App\Domain\Media\MediaService;
use App\Domain\Verification\VerificationRules;
use App\Http\Controllers\Controller;
use App\Models\Influencer;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Verification centre: shows exactly which features need which checks (owner's matrix) and lets users complete them. */
class VerificationController extends Controller
{
    use ResolvesActor;

    public function index(Request $r, VerificationRules $rules)
    {
        $me = $this->actor($r);
        $aud = $this->area($r);
        $records = $me->verificationsList()->latest()->get()->groupBy('type');
        $status = [];
        foreach (array_keys(VerificationRules::TYPES) as $type) {
            $status[$type] = match ($type) {
                'email' => $me->email_verified_at ? 'approved' : 'missing',
                'phone' => $me->phone_verified_at ? 'approved' : ($me->phone ? 'missing' : 'no_phone'),
                'face' => $me instanceof Influencer ? ($me->face_photo_path ? 'approved' : 'missing') : 'n/a',
                'social' => $me instanceof Influencer ? ($me->is_verified ? 'approved' : ($records->get('social')?->first()?->status ?? 'missing')) : 'n/a',
                'gst' => $me instanceof Influencer ? 'n/a' : ($records->get('gst')?->first()?->status ?? 'missing'),
                default => $records->get($type)?->first()?->status ?? 'missing',
            };
        }

        return Inertia::render('App/Verification', [
            'types' => VerificationRules::TYPES, 'status' => $status,
            'notes' => $records->map(fn ($g) => $g->first()?->note)->filter(),
            'features' => collect(VerificationRules::FEATURES[$aud])->map(fn ($label, $f) => ['key' => $f, 'label' => __('ui.verify.features.'.$f) !== 'ui.verify.features.'.$f ? __('ui.verify.features.'.$f) : $label,
                'needs' => $rules->requiredFor($f, $aud), 'missing' => $rules->missing($me, $f)])->values(),
            'contact' => ['email' => $me->email, 'phone' => $me->phone], 'area' => $aud,
        ]);
    }

    /** Step 1 of in-place phone check: save the number (unverified) and text a 6-digit code. */
    public function phoneSend(Request $r, \App\Domain\Security\Otp $otp)
    {
        $me = $this->actor($r);
        $table = $me instanceof Influencer ? 'influencers' : 'users';
        $digits = preg_replace('/\D/', '', (string) $r->input('phone'));
        $digits = strlen($digits) === 12 && str_starts_with($digits, '91') ? substr($digits, 2) : $digits;
        $r->merge(['phone' => $digits]);
        $r->validate(['phone' => ['required', 'regex:/^[6-9]\d{9}$/', \Illuminate\Validation\Rule::unique($table, 'phone')->ignore($me->id)]], ['phone.regex' => __('ui.verify.phone_bad'), 'phone.unique' => __('ui.verify.phone_taken')]);
        if ($me->phone !== $digits) {
            $me->forceFill(['phone' => $digits, 'phone_verified_at' => null])->save();
        }
        if ($me->phone_verified_at) {
            return response()->json(['verified' => true]);
        }
        $otp->send($digits, 'verify:'.$this->area($r), 'phone');
        $dev = app()->environment('local') && ! app(\App\Domain\Notify\Sms::class)->configured();

        return response()->json(['sent' => true, 'masked' => substr($digits, 0, 2).'******'.substr($digits, -2), 'test_mode' => $dev]);
    }

    /** Step 2: check the code. */
    public function phoneVerify(Request $r, \App\Domain\Security\Otp $otp)
    {
        $me = $this->actor($r);
        $d = $r->validate(['code' => 'required|digits:6']);
        abort_unless($me->phone, 422);
        if (! $otp->verify($me->phone, 'verify:'.$this->area($r), $d['code'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['code' => __('ui.auth.otp_wrong')]);
        }
        $me->forceFill(['phone_verified_at' => now()])->save();

        return response()->json(['verified' => true]);
    }

    public function submit(Request $r, MediaService $media)
    {
        $me = $this->actor($r);
        $d = $r->validate(['type' => 'required|in:kyc,social,gst,bank', 'pan' => ['nullable', 'required_if:type,kyc', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'], 'name_on_pan' => 'nullable|required_if:type,kyc|string|max:120',
            'gstin' => ['nullable', 'required_if:type,gst', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'], 'handle' => 'nullable|required_if:type,social|string|max:60', 'platform' => 'nullable|required_if:type,social|in:instagram,youtube,facebook,moj,josh,sharechat',
            'document' => 'required|file|max:6144|mimes:jpg,jpeg,png,webp,pdf']);
        if ($me->verificationsList()->where('type', $d['type'])->where('status', 'pending')->exists()) {
            return $this->fail(__('ui.verify.already_pending'));
        }
        $data = array_filter(['pan' => $d['pan'] ?? null, 'name' => $d['name_on_pan'] ?? null, 'gstin' => $d['gstin'] ?? null, 'handle' => isset($d['handle']) ? ltrim($d['handle'], '@') : null, 'platform' => $d['platform'] ?? null]);
        $rec = $me->verificationsList()->create(['type' => $d['type'], 'status' => 'pending', 'data' => $data, 'document_path' => $media->document($r->file('document'), 'verification/'.$d['type'])]);
        if ($d['type'] === 'gst' && ! $me instanceof Influencer) {
            $me->update(['gstin' => $d['gstin']]);
        }

        if (app(\App\Domain\Verification\Kyc\KycManager::class)->run($rec) === true) {
            return $this->ok(__('ui.verify.auto_approved'));
        }

        return $this->ok(__('ui.verify.submitted'));
    }
}
