<?php

namespace App\Http\Controllers\Creator;

use App\Domain\Media\MediaService;
use App\Domain\Moderation\Moderation;
use App\Domain\Moderation\Ocr;
use App\Domain\Trust\TrustScore;
use App\Http\Controllers\Controller;
use App\Models\AudienceInsight;
use App\Models\AvailabilityBlock;
use App\Models\Category;
use App\Models\Influencer;
use App\Models\Location;
use App\Models\SocialAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Creator profile editor. Every public text is scanned for contact details (phone, email, handles, "DM me"…). */
class ProfileController extends Controller
{
    public const PLATFORMS = ['instagram' => 'https://instagram.com/', 'youtube' => 'https://youtube.com/@', 'facebook' => 'https://facebook.com/', 'moj' => 'https://mojapp.in/@', 'josh' => 'https://share.myjosh.in/profile/', 'sharechat' => 'https://sharechat.com/profile/'];

    private function guardText(Influencer $c, string $text, string $field): void
    {
        if ($text !== '' && app(Moderation::class)->review($c, $text, 'profile')) {
            throw ValidationException::withMessages([$field => __('ui.moderation.contact_found')]);
        }
    }

    public function edit(Request $r)
    {
        $c = $r->user('influencer')->load(['city', 'categories', 'socialAccounts', 'audience', 'availabilityBlocks' => fn ($q) => $q->where('ends_on', '>=', now()->toDateString())->orderBy('starts_on'), 'workCities']);

        return Inertia::render('App/Creator/Profile', [
            'me' => [...$c->only('name', 'username', 'bio', 'gender', 'age_band', 'travel_radius_km', 'vacation_mode', 'city_id'), 'photo' => $c->facePhotoUrl(), 'cover' => media_url($c->cover_path),
                'city' => $c->city?->label(), 'languages' => array_values(array_filter(array_map('trim', explode(',', (string) $c->languages)))), 'categories' => $c->categories->pluck('id'),
                'primary' => $c->categories->firstWhere('pivot.is_primary', true)?->id, 'work_cities' => $c->workCities->map(fn ($l) => ['id' => $l->id, 'name' => $l->label()]),
                'vacation_until' => $c->vacation_until?->toDateString(), 'strength' => $c->computeProfileStrength(), 'url' => route('creators.show', $c->username), 'can_rename' => $c->bookings()->doesntExist()],
            'socials' => $c->socialAccounts->map(fn ($s) => ['platform' => $s->platform, 'handle' => $s->handle, 'followers' => $s->followers_count, 'er' => $s->engagement_rate, 'verified' => (bool) $s->verified_at, 'proof' => (bool) $s->proof_path]),
            'audience' => $c->audience ? ['cities' => $c->audience->top_cities ?? [], 'age' => $c->audience->age_split ?? [], 'gender' => $c->audience->gender_split ?? [], 'verified' => (bool) $c->audience->verified_at] : null,
            'blocks' => $c->availabilityBlocks->map(fn ($b) => ['id' => $b->id, 'from' => $b->starts_on->toDateString(), 'to' => $b->ends_on->toDateString(), 'reason' => $b->reason]),
            'categories' => Category::where('is_active', true)->orderBy('sort')->get(['id', 'name', 'name_hi', 'icon', 'parent_id'])->map(fn ($x) => ['id' => $x->id, 'name' => $x->label(), 'icon' => $x->icon, 'parent' => $x->parent_id]),
            'languages' => (array) setting('discovery.languages', ['Hindi', 'English', 'Bhojpuri', 'Marathi', 'Bengali', 'Tamil', 'Telugu', 'Gujarati', 'Punjabi', 'Kannada', 'Malayalam', 'Odia']),
            'platforms' => array_keys(self::PLATFORMS), 'photoRules' => setting('trust.face_photo_rules_'.app()->getLocale()) ?: setting('trust.face_photo_rules_en'),
            'maxCategories' => (int) setting('discovery.max_categories', 3),
        ]);
    }

    public function update(Request $r)
    {
        $c = $r->user('influencer');
        $d = $r->validate(['name' => 'required|string|min:2|max:80', 'bio' => 'nullable|string|max:1000', 'city_id' => 'required|exists:locations,id', 'gender' => 'nullable|in:female,male,other',
            'age_band' => 'nullable|in:13-17,18-24,25-34,35-44,45+', 'languages' => 'nullable|array|max:8', 'languages.*' => 'string|max:30', 'travel_radius_km' => 'nullable|integer|min:0|max:2000',
            'categories' => 'required|array|min:1|max:'.(int) setting('discovery.max_categories', 3), 'categories.*' => 'exists:categories,id', 'primary' => 'required|integer|in_array:categories.*',
            'work_cities' => 'nullable|array|max:10', 'work_cities.*' => 'exists:locations,id',
            'username' => ['nullable', 'regex:/^[a-z0-9_.]{3,30}$/', Rule::unique('influencers', 'username')->ignore($c->id)]]);
        $this->guardText($c, (string) ($d['bio'] ?? ''), 'bio');
        $this->guardText($c, (string) $d['name'], 'name');
        DB::transaction(function () use ($c, $d) {
            $oldCity = $c->city_id;
            $oldCats = $c->categories()->pluck('categories.id')->all();
            $c->fill(['name' => strip_tags($d['name']), 'bio' => isset($d['bio']) ? strip_tags($d['bio']) : null, 'city_id' => $d['city_id'], 'gender' => $d['gender'] ?? null, 'age_band' => $d['age_band'] ?? null,
                'languages' => implode(',', $d['languages'] ?? []), 'travel_radius_km' => (int) ($d['travel_radius_km'] ?? 0)]);
            if (! empty($d['username']) && $d['username'] !== $c->username && $c->bookings()->doesntExist()) {
                $c->username = $d['username'];
            }
            $c->save();
            $c->categories()->sync(collect($d['categories'])->mapWithKeys(fn ($id) => [$id => ['is_primary' => (int) $id === (int) $d['primary']]])->all());
            $c->workCities()->sync($d['work_cities'] ?? []);
            if ($oldCity !== (int) $d['city_id']) {
                $oldCity && Location::whereKey($oldCity)->where('creators_count', '>', 0)->toBase()->decrement('creators_count');
                Location::whereKey($d['city_id'])->toBase()->increment('creators_count');
            }
            foreach (array_diff($oldCats, $d['categories']) as $gone) {
                Category::whereKey($gone)->where('creators_count', '>', 0)->toBase()->decrement('creators_count');
            }
            foreach (array_diff($d['categories'], $oldCats) as $new) {
                Category::whereKey($new)->toBase()->increment('creators_count');
            }
            $c->forceFill(['profile_strength' => $c->computeProfileStrength()])->save();
        });

        return $r->boolean('finish') ? redirect()->route('creator.home')->with('success', __('ui.creator.profile_live')) : $this->ok(__('ui.common.saved'));
    }

    /** Face photo is mandatory for listing: real face, no contact details / poster text on the image. */
    public function photo(Request $r, MediaService $media, Ocr $ocr)
    {
        $c = $r->user('influencer');
        $r->validate(['photo' => 'nullable|required_without:cover|file|image|mimes:jpg,jpeg,png,webp|max:12288|dimensions:min_width=300,min_height=300', 'cover' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:12288'], [
            'photo.dimensions' => __('ui.media.too_small'), 'photo.max' => __('ui.media.too_big'), 'cover.max' => __('ui.media.too_big'),
            'photo.image' => __('ui.media.bad_type'), 'photo.mimes' => __('ui.media.bad_type'), 'cover.image' => __('ui.media.bad_type'), 'cover.mimes' => __('ui.media.bad_type'),
        ]);
        $old = [$c->face_photo_path, $c->cover_path];
        if ($f = $r->file('photo')) {
            $this->screenPhoto($c, $ocr, $f->getRealPath(), 'photo', (int) setting('trust.photo_max_words', 12));
            $c->face_photo_path = $media->image($f, 'faces', 1200, $c, false, false);
        }
        if ($f = $r->file('cover')) {
            $this->screenPhoto($c, $ocr, $f->getRealPath(), 'cover', 0);
            $c->cover_path = $media->image($f, 'covers', 2000, $c, false, false);
        }
        $c->save();
        $c->forceFill(['profile_strength' => $c->computeProfileStrength()])->save();
        // Old files are not needed any more (keeps storage small); placeholders/seed images are never deleted.
        foreach ($old as $i => $p) {
            if ($p && $p !== [$c->face_photo_path, $c->cover_path][$i] && ! preg_match('#^(images|brand)/#', $p)) {
                rescue(fn () => \Illuminate\Support\Facades\Storage::disk(config('kuyoto.media_disk'))->delete($p), null, false);
            }
        }
        app(\App\Domain\Cms\CmsData::class)->flush();
        \Illuminate\Support\Facades\Cache::forget('home.creator.'.$c->id);
        if ($c->face_photo_path && ! $c->interest_alert_at && $c->rateCards()->where('is_active', true)->exists()) {
            dispatch(fn () => app(\App\Domain\Growth\InterestAlerts::class)->creatorLive($c->fresh()))->afterResponse();
        }

        return $this->ok(__('ui.creator.photo_saved'));
    }

    /** Server-side twin of the in-browser check (runs when an OCR driver is installed on the server). */
    private function screenPhoto(Influencer $c, Ocr $ocr, string $path, string $field, int $maxWords): void
    {
        if (! setting('trust.photo_ocr_check', true)) {
            return;
        }
        $text = (string) rescue(fn () => $ocr->read($path), '', false);
        if (trim($text) === '') {
            return;
        }
        if ($found = app(Moderation::class)->findings($text)) {
            app(\App\Domain\Audit\Audit::class)->log('trust.photo_rejected', $c, null, ['field' => $field, 'findings' => $found]);
            $what = implode(', ', array_unique(array_map(fn ($f) => __('ui.moderation.kind_'.$f['type']), $found)));
            throw ValidationException::withMessages([$field => str_replace(':what', $what, (string) setting('trust.photo_reject_message', __('ui.moderation.photo_contact')))]);
        }
        $words = preg_match_all('/\b[\p{L}\p{N}]{3,}\b/u', $text);
        if ($maxWords > 0 && $words > $maxWords) {
            throw ValidationException::withMessages([$field => __('ui.moderation.photo_text')]);
        }
    }

    public function social(Request $r, MediaService $media)
    {
        $c = $r->user('influencer');
        $d = $r->validate(['platform' => 'required|in:'.implode(',', array_keys(self::PLATFORMS)), 'handle' => ['required', 'regex:/^@?[A-Za-z0-9_.\-]{2,60}$/'], 'followers' => 'required|integer|min:0|max:500000000',
            'er' => 'nullable|numeric|min:0|max:100', 'proof' => 'nullable|image|max:6144']);
        $handle = ltrim($d['handle'], '@');
        if (app(\App\Domain\Trust\Blacklist::class)->blocked(handle: $handle)) {
            throw ValidationException::withMessages(['handle' => __('ui.auth.blocked')]);
        }
        $existing = SocialAccount::where('influencer_id', $c->id)->where('platform', $d['platform'])->first();
        $changed = ! $existing || $existing->handle !== $handle || (int) $existing->followers_count !== (int) $d['followers'];
        $acc = SocialAccount::updateOrCreate(['influencer_id' => $c->id, 'platform' => $d['platform']], ['handle' => $handle, 'url' => self::PLATFORMS[$d['platform']].$handle,
            'followers_count' => (int) $d['followers'], 'engagement_rate' => $d['er'] ?? null, 'verified_at' => $changed ? null : $existing?->verified_at]);
        if ($f = $r->file('proof')) {
            $acc->update(['proof_path' => $media->document($f, 'proofs')]);
            if (! $c->verificationsList()->where('type', 'social')->where('status', 'pending')->exists()) {
                $c->verificationsList()->create(['type' => 'social', 'status' => 'pending', 'data' => ['platform' => $d['platform'], 'handle' => $handle, 'followers' => (int) $d['followers']], 'document_path' => $acc->proof_path]);
            }
        }
        $total = (int) SocialAccount::where('influencer_id', $c->id)->max('followers_count');
        $er = (float) SocialAccount::where('influencer_id', $c->id)->whereNotNull('engagement_rate')->avg('engagement_rate');
        $c->forceFill(['followers_count' => $total, 'avg_engagement' => round($er, 2)])->save();
        $c->forceFill(['profile_strength' => $c->computeProfileStrength()])->save();
        app(TrustScore::class)->recompute($c);

        return $this->ok(__('ui.creator.social_saved'));
    }

    public function removeSocial(Request $r, string $platform)
    {
        $c = $r->user('influencer');
        SocialAccount::where('influencer_id', $c->id)->where('platform', $platform)->delete();
        $c->forceFill(['followers_count' => (int) SocialAccount::where('influencer_id', $c->id)->max('followers_count')])->save();

        return $this->ok(__('ui.common.deleted'));
    }

    public function audience(Request $r, MediaService $media)
    {
        $c = $r->user('influencer');
        $d = $r->validate(['cities' => 'nullable|array|max:5', 'cities.*.city' => 'required|string|max:60', 'cities.*.pct' => 'required|numeric|min:0|max:100',
            'age' => 'nullable|array', 'age.*' => 'numeric|min:0|max:100', 'gender' => 'nullable|array', 'gender.*' => 'numeric|min:0|max:100', 'proof' => 'nullable|image|max:6144']);
        $a = AudienceInsight::firstOrNew(['influencer_id' => $c->id]);
        $a->fill(['top_cities' => array_values($d['cities'] ?? []), 'age_split' => $d['age'] ?? null, 'gender_split' => $d['gender'] ?? null, 'verified_at' => null]);
        if ($f = $r->file('proof')) {
            $a->proof_path = $media->document($f, 'proofs');
        }
        $a->save();

        return $this->ok(__('ui.common.saved'));
    }

    public function availability(Request $r)
    {
        $c = $r->user('influencer');
        $d = $r->validate(['from' => 'required|date|after_or_equal:today', 'to' => 'required|date|after_or_equal:from', 'reason' => 'nullable|string|max:120']);
        AvailabilityBlock::create(['influencer_id' => $c->id, 'starts_on' => $d['from'], 'ends_on' => $d['to'], 'reason' => isset($d['reason']) ? strip_tags($d['reason']) : null]);

        return $this->ok(__('ui.creator.dates_blocked'));
    }

    public function removeBlock(Request $r, AvailabilityBlock $block)
    {
        $this->own($block->influencer_id === $r->user('influencer')->id);
        $block->delete();

        return $this->ok(__('ui.common.deleted'));
    }
}
