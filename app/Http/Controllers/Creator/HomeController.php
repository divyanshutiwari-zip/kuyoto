<?php

namespace App\Http\Controllers\Creator;

use App\Domain\Booking\BookingPresenter;
use App\Domain\Ledger\Wallets;
use App\Domain\Settings\Entitlements;
use App\Domain\Verification\VerificationRules;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Campaign;
use App\Models\Category;
use App\Models\MgmtContentItem;
use App\Models\MgmtTask;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Creator home: money, requests, profile strength, customisable widgets (order/visibility saved per creator). */
class HomeController extends Controller
{
    public const WIDGETS = ['earnings', 'requests', 'strength', 'performance', 'bookings', 'campaigns', 'calendar', 'tasks', 'tips'];

    public function index(Request $r, Wallets $wallets, BookingPresenter $present, Entitlements $ent, VerificationRules $rules)
    {
        $c = $r->user('influencer');
        $w = $wallets->for($c);
        $month = (int) WalletTransaction::where('wallet_id', $w->id)->where('reason', 'earning_released')->where('created_at', '>=', now()->startOfMonth())->sum('amount');
        $last = (int) WalletTransaction::where('wallet_id', $w->id)->where('reason', 'earning_released')->whereBetween('created_at', [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()])->sum('amount');
        $bookings = Booking::with(['user:id,name,business_name,logo_path', 'financials'])->where('influencer_id', $c->id)->whereIn('state', \App\Domain\Booking\BookingStateMachine::OPEN_STATES)->latest('updated_at')->limit(20)->get();
        $strength = $c->computeProfileStrength();
        if ($strength !== $c->profile_strength) {
            $c->forceFill(['profile_strength' => $strength])->saveQuietly();
        }
        $prefs = (array) ($c->dashboard_prefs ?? []);
        $hasTool = $ent->allows($c, 'tool.access') || $ent->inTrial($c);

        return Inertia::render('App/Creator/Home', [
            'greeting' => ['name' => strtok($c->name, ' '), 'username' => $c->username, 'photo' => $c->facePhotoUrl(), 'status' => $c->status, 'hidden_until' => $c->hidden_until?->isFuture() ? $c->hidden_until->toDayDateTimeString() : null,
                'vacation' => (bool) $c->vacation_mode, 'url' => route('creators.show', $c->username)],
            'widgets' => array_values(array_unique(array_merge(array_intersect((array) ($prefs['widgets'] ?? []), self::WIDGETS), self::WIDGETS))),
            'hiddenWidgets' => array_values(array_intersect((array) ($prefs['hidden'] ?? []), self::WIDGETS)),
            'money' => ['available' => $w->balance, 'pending' => $w->pending, 'month' => $month, 'last_month' => $last, 'dues' => (int) $c->commission_due],
            'requests' => $bookings->whereIn('state', ['requested'])->values()->map(fn ($b) => $present->card($b, 'creator')),
            'bookings' => $bookings->whereNotIn('state', ['requested'])->take(6)->values()->map(fn ($b) => $present->card($b, 'creator')),
            'performance' => ['views' => (int) $c->profile_views, 'appearances' => (int) $c->search_appearances, 'rating' => (float) $c->rating, 'reviews' => (int) $c->reviews_count,
                'response' => $c->response_minutes, 'completion' => (float) $c->completion_rate, 'trust' => (int) $c->trust_score,
                'views_series' => \App\Models\AnalyticsEvent::where('name', 'profile.view')->where('props->creator', $c->id)->where('created_at', '>=', now()->subDays(13)->startOfDay())
                    ->selectRaw('DATE(created_at) d, COUNT(*) v')->groupBy('d')->pluck('v', 'd')],
            'strength' => ['score' => $strength, 'missing' => $this->missing($c)],
            'listed' => $rules->passes($c, 'directory.listed') && $c->face_photo_path,
            'listing_needs' => $rules->missing($c, 'directory.listed'),
            'campaigns' => feature('open_campaigns') ? Campaign::where('type', 'open')->where('status', 'live')->with('user:id,business_name,logo_path')
                ->where(fn ($q) => $q->whereNull('city_id')->orWhere('city_id', $c->city_id))->where(fn ($q) => $q->whereNull('category_id')->orWhereIn('category_id', $c->categories()->pluck('categories.id')))
                ->latest()->limit(4)->get()->map(fn ($x) => ['id' => $x->public_id, 'title' => $x->title, 'brand' => $x->user?->business_name, 'logo' => $x->user?->logoUrl(), 'budget' => [$x->budget_min, $x->budget_max]]) : [],
            'calendar' => $hasTool ? MgmtContentItem::where('influencer_id', $c->id)->whereNotNull('due_at')->where('due_at', '>=', now()->startOfDay())->orderBy('due_at')->limit(5)->get(['id', 'title', 'platform', 'status', 'due_at']) : null,
            'tasks' => $hasTool ? MgmtTask::where('influencer_id', $c->id)->whereNull('done_at')->orderByRaw('due_at IS NULL')->orderBy('due_at')->limit(5)->get(['id', 'title', 'due_at']) : null,
            'tips' => array_values(array_filter((array) setting('creator.tips_'.app()->getLocale(), [])) ?: (array) setting('creator.tips_en', [])),
            'plan' => ['slug' => $ent->planSlug($c), 'name' => $ent->plan($c)?->t('name'), 'trial' => $ent->inTrial($c), 'tool' => $hasTool],
            'strikes' => $c->strikes()->where('is_active', true)->count(),
        ]);
    }

    private function missing($c): array
    {
        $c->loadMissing(['categories', 'socialAccounts', 'portfolios', 'rateCards']);
        $out = [];
        ! $c->face_photo_path && $out[] = ['key' => 'photo', 'url' => route('creator.profile').'#photo'];
        mb_strlen((string) $c->bio) < 80 && $out[] = ['key' => 'bio', 'url' => route('creator.profile').'#bio'];
        $c->socialAccounts->isEmpty() && $out[] = ['key' => 'socials', 'url' => route('creator.profile').'#socials'];
        $c->portfolios->count() < 3 && $out[] = ['key' => 'portfolio', 'url' => route('creator.portfolio')];
        $c->rateCards->isEmpty() && $out[] = ['key' => 'rates', 'url' => route('creator.rates')];
        ! $c->phone_verified_at && $out[] = ['key' => 'phone', 'url' => route('creator.verification')];
        ! $c->email_verified_at && $out[] = ['key' => 'email', 'url' => route('creator.verification')];
        (! $c->languages || ! $c->gender || ! $c->age_band) && $out[] = ['key' => 'details', 'url' => route('creator.profile').'#details'];

        return $out;
    }

    public function prefs(Request $r)
    {
        $c = $r->user('influencer');
        $d = $r->validate(['widgets' => 'nullable|array', 'widgets.*' => 'in:'.implode(',', self::WIDGETS), 'hidden' => 'nullable|array', 'hidden.*' => 'in:'.implode(',', self::WIDGETS), 'vacation' => 'nullable|boolean', 'vacation_until' => 'nullable|date|after:today']);
        $prefs = (array) $c->dashboard_prefs;
        isset($d['widgets']) && $prefs['widgets'] = array_values($d['widgets']);
        isset($d['hidden']) && $prefs['hidden'] = array_values($d['hidden']);
        $c->dashboard_prefs = $prefs;
        if (array_key_exists('vacation', $d) && $d['vacation'] !== null) {
            $c->vacation_mode = (bool) $d['vacation'];
            $c->vacation_until = $d['vacation_until'] ?? null;
        }
        $c->save();

        return back();
    }

    public function onboarding(Request $r)
    {
        $c = $r->user('influencer')->load(['city', 'categories', 'socialAccounts', 'rateCards']);

        return Inertia::render('App/Creator/Onboarding', [
            'me' => ['name' => $c->name, 'username' => $c->username, 'photo' => media_url($c->face_photo_path), 'bio' => $c->bio, 'city_id' => $c->city_id, 'city' => $c->city?->label(), 'gender' => $c->gender, 'age_band' => $c->age_band,
                'languages' => array_filter(explode(',', (string) $c->languages)), 'categories' => $c->categories->pluck('id'), 'primary' => $c->categories->firstWhere('pivot.is_primary', true)?->id,
                'socials' => $c->socialAccounts->map(fn ($s) => ['platform' => $s->platform, 'handle' => $s->handle, 'followers' => $s->followers_count]), 'rates' => $c->rateCards->map(fn ($x) => ['deliverable' => $x->deliverable, 'rate' => $x->rate / 100])],
            'categories' => Category::where('is_active', true)->orderBy('sort')->get(['id', 'name', 'name_hi', 'icon', 'parent_id'])->map(fn ($x) => ['id' => $x->id, 'name' => $x->label(), 'icon' => $x->icon, 'parent' => $x->parent_id]),
            'languages' => (array) setting('discovery.languages', ['Hindi', 'English', 'Bhojpuri', 'Marathi', 'Bengali', 'Tamil', 'Telugu', 'Gujarati', 'Punjabi', 'Kannada', 'Malayalam', 'Odia']),
            'deliverables' => (array) setting('commerce.deliverable_types', ['reel', 'story', 'post', 'carousel', 'youtube_video', 'youtube_short', 'visit', 'event', 'ugc']),
            'photoRules' => setting('trust.face_photo_rules_'.app()->getLocale()) ?: setting('trust.face_photo_rules_en'),
        ]);
    }
}
