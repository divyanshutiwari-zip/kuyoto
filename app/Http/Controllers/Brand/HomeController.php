<?php

namespace App\Http\Controllers\Brand;

use App\Domain\Booking\BookingPresenter;
use App\Domain\Ledger\Wallets;
use App\Domain\Media\MediaService;
use App\Domain\Search\CreatorSearch;
use App\Domain\Settings\Entitlements;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\ShortlistItem;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Brand dashboard: what needs action, spend, recommendations by city/category, plan usage. */
class HomeController extends Controller
{
    public function index(Request $r, BookingPresenter $present, CreatorSearch $search, Entitlements $ent)
    {
        $u = $r->user('web');
        $open = Booking::with(['influencer:id,name,username,face_photo_path', 'financials'])->where('user_id', $u->id)->whereIn('state', \App\Domain\Booking\BookingStateMachine::OPEN_STATES)->latest('updated_at')->limit(30)->get();
        $todo = $open->filter(fn ($b) => in_array($b->state, ['countered', 'accepted', 'payment_pending', 'delivered'], true))->values();
        $spend = (int) \App\Models\BookingFinancial::whereHas('booking', fn ($q) => $q->where('user_id', $u->id)->where('paid_at', '>=', now()->startOfMonth()))->sum('brand_pays_total');
        // "Picked for you": the niche this brand browses/books most (interest engine), else its own category, in its city.
        $int = app(\App\Domain\Growth\Interests::class);
        $topCats = $int->top($u, 'cat', 2) ?: array_filter([$u->category_id]);
        $catSlug = $topCats ? Category::whereKey($topCats[0])->value('slug') : null;
        // Only the brand's own area (city + nearby). Other cities only when the brand searches for them.
        $area = app(\App\Domain\Geo\Geo::class)->areaIds($u->city_id) ?: [0];
        $recommended = $search->query(array_filter(['city_ids' => $area, 'category' => $catSlug]))->limit(8)->get();
        if ($recommended->count() < 4) {
            $recommended = $recommended->merge($search->query(['city_ids' => $area])->limit(8)->get())->unique('id')->take(8);
        }
        $month = Booking::where('user_id', $u->id)->where('created_at', '>=', now()->startOfMonth())->count();
        $limit = $ent->limit($u, 'brand.bookings_per_month', -1);

        return Inertia::render('App/Brand/Home', [
            'greeting' => ['name' => strtok($u->name, ' '), 'business' => $u->business_name, 'city' => $u->city?->label(), 'city_slug' => $u->city?->slug, 'logo' => $u->logoUrl()],
            'interests' => $int->labels($u),
            'stats' => ['active' => $open->count(), 'spend' => $spend, 'saved' => ShortlistItem::whereHas('shortlist', fn ($q) => $q->where('user_id', $u->id))->count(),
                'completed' => Booking::where('user_id', $u->id)->where('state', 'completed')->count(),
                'unread' => Conversation::where('user_id', $u->id)->whereColumn('last_message_at', '>', 'user_last_read_at')->orWhere(fn ($q) => $q->where('user_id', $u->id)->whereNull('user_last_read_at')->whereNotNull('last_message_at'))->count()],
            'todo' => $todo->map(fn ($b) => $present->card($b, 'brand') + ['action' => match ($b->state) { 'countered' => 'accept_counter', 'delivered' => 'approve', default => 'pay' }]),
            'bookings' => $open->take(6)->map(fn ($b) => $present->card($b, 'brand'))->values(),
            'recommended' => $search->cards($recommended),
            'wallet' => app(Wallets::class)->for($u)->balance,
            'plan' => ['slug' => $ent->planSlug($u), 'name' => $ent->plan($u)?->t('name'), 'used' => $month, 'limit' => $limit],
            'checklist' => [
                ['key' => 'profile', 'done' => (bool) ($u->business_name && $u->city_id && $u->logo_path), 'url' => route('brand.onboarding')],
                ['key' => 'email', 'done' => (bool) $u->email_verified_at, 'url' => route('brand.verification')],
                ['key' => 'phone', 'done' => (bool) $u->phone_verified_at, 'url' => route('brand.verification')],
                ['key' => 'shortlist', 'done' => ShortlistItem::whereHas('shortlist', fn ($q) => $q->where('user_id', $u->id))->exists(), 'url' => route('creators.index')],
                ['key' => 'booking', 'done' => Booking::where('user_id', $u->id)->exists(), 'url' => route('creators.index')],
            ],
            'categories' => Category::where('is_active', true)->whereNull('parent_id')->orderByDesc('creators_count')->limit(10)->get(['name', 'name_hi', 'slug', 'icon'])->map(fn ($c) => ['name' => $c->label(), 'slug' => $c->slug, 'icon' => $c->icon]),
        ]);
    }

    public function onboarding(Request $r)
    {
        $u = $r->user('web')->load('city');

        return Inertia::render('App/Brand/Onboarding', [
            'me' => ['name' => $u->name, 'business_name' => $u->business_name, 'brand_type' => $u->brand_type, 'category_id' => $u->category_id, 'city_id' => $u->city_id, 'city' => $u->city?->label(),
                'website' => $u->website, 'gstin' => $u->gstin, 'logo' => $u->logoUrl(), 'phone' => $u->phone],
            'categories' => Category::where('is_active', true)->whereNull('parent_id')->orderBy('sort')->get(['id', 'name', 'name_hi', 'icon'])->map(fn ($c) => ['id' => $c->id, 'name' => $c->label(), 'icon' => $c->icon]),
            'brandTypes' => (array) setting('auth.brand_types', ['local_business' => 'Local business / shop', 'restaurant' => 'Restaurant / café', 'd2c' => 'D2C brand', 'agency' => 'Agency', 'event' => 'Event / wedding', 'education' => 'Coaching / education', 'other' => 'Other']),
        ]);
    }

    public function updateProfile(Request $r, MediaService $media)
    {
        $u = $r->user('web');
        if ($r->filled('website') && ! preg_match('#^https?://#i', (string) $r->input('website'))) {
            $r->merge(['website' => 'https://'.ltrim((string) $r->input('website'), '/@')]);
        }
        $d = $r->validate(['name' => 'required|string|max:80', 'business_name' => 'required|string|max:120', 'brand_type' => 'required|string|max:30', 'category_id' => 'nullable|exists:categories,id',
            'city_id' => 'required|exists:locations,id', 'website' => 'nullable|url|max:255', 'gstin' => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/', 'unique:users,phone,'.$u->id], 'logo' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:12288'], ['logo.max' => __('ui.media.too_big'), 'logo.image' => __('ui.media.bad_type'), 'logo.mimes' => __('ui.media.bad_type')]);
        $oldLogo = $u->logo_path;
        if ($r->file('logo')) {
            $d['logo_path'] = $media->image($r->file('logo'), 'logos', 600, $u, false, false);
        }
        unset($d['logo']);
        if (($d['phone'] ?? null) !== $u->phone) {
            $d['phone_verified_at'] = null;
        }
        $u->update(array_map(fn ($v) => is_string($v) ? strip_tags($v) : $v, $d));
        if (isset($d['logo_path']) && $oldLogo && $oldLogo !== $d['logo_path'] && ! preg_match('#^(images|brand)/#', $oldLogo)) {
            rescue(fn () => \Illuminate\Support\Facades\Storage::disk(config('kuyoto.media_disk'))->delete($oldLogo), null, false);
        }
        app(\App\Domain\Growth\Interests::class)->record($u, 'signup', ['cat' => array_filter([$d['category_id'] ?? null]), 'city' => [$d['city_id']]]);

        return $r->boolean('finish')
            ? redirect()->intended(route('creators.index', array_filter(['city' => $u->city?->slug])))->with('success', __('ui.brand.profile_saved'))
            : $this->ok(__('ui.brand.profile_saved'));
    }
}
