<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Ledger\Wallets;
use App\Domain\Moderation\Moderation;
use App\Domain\Notify\Notifier;
use App\Domain\Pricing\Pricing;
use App\Domain\Trust\TrustScore;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Influencer;
use App\Models\Plan;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CreatorController extends Controller
{
    public function __construct(private readonly Audit $audit) {}

    public function index(Request $r)
    {
        $q = Influencer::query()->with(['city:id,name', 'categories:id,name,slug']);
        if ($s = trim((string) $r->query('q'))) {
            $like = '%'.addcslashes($s, '%_').'%';
            $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('username', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like));
        }
        $q->when($r->query('status'), fn ($w, $v) => $w->where('status', $v))
            ->when($r->query('verified') !== null && $r->query('verified') !== '', fn ($w) => $w->where('is_verified', $r->boolean('verified')))
            ->when($r->query('city'), fn ($w, $v) => $w->where('city_id', $v))
            ->when($r->query('category'), fn ($w, $v) => $w->whereHas('categories', fn ($c) => $c->where('categories.id', $v)))
            ->when($r->query('featured'), fn ($w) => $w->where('is_featured', true))
            ->when($r->query('hidden'), fn ($w) => $w->where('hidden_until', '>', now()));
        $sort = in_array($r->query('sort'), ['created_at', 'followers_count', 'rating', 'trust_score', 'profile_strength', 'last_active_at'], true) ? $r->query('sort') : 'created_at';
        $page = $q->orderByDesc($sort)->paginate(30)->withQueryString();

        return Inertia::render('Admin/Creators/Index', [
            'items' => $page->through(fn (Influencer $i) => ['id' => $i->public_id, 'name' => $i->name, 'username' => $i->username, 'photo' => $i->facePhotoUrl(), 'city' => $i->city?->name,
                'categories' => $i->categories->pluck('name'), 'followers' => compact_number((int) $i->followers_count), 'status' => $i->status, 'verified' => $i->is_verified, 'featured' => $i->is_featured,
                'hidden' => $i->isHidden(), 'trust' => $i->trust_score, 'strength' => $i->profile_strength, 'rating' => (float) $i->rating, 'joined' => $i->created_at?->toDateString(), 'active' => $i->last_active_at?->diffForHumans()]),
            'filters' => $r->only('q', 'status', 'verified', 'city', 'category', 'featured', 'hidden', 'sort'),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'counts' => ['all' => Influencer::count(), 'active' => Influencer::where('status', 'active')->count(), 'suspended' => Influencer::where('status', 'suspended')->count(), 'verified' => Influencer::where('is_verified', true)->count()],
        ]);
    }

    public function show(Influencer $influencer)
    {
        $i = $influencer->load(['city', 'categories', 'socialAccounts', 'rateCards', 'portfolios', 'strikes' => fn ($q) => $q->latest(), 'payoutAccounts', 'audience']);
        $wallet = app(Wallets::class)->for($i);

        return Inertia::render('Admin/Creators/Show', [
            'creator' => [...$i->only('public_id', 'name', 'username', 'email', 'phone', 'bio', 'status', 'status_reason', 'gender', 'age_band', 'languages', 'is_verified', 'is_featured', 'is_ambassador', 'is_trusted', 'level', 'vacation_mode',
                'trust_score', 'profile_strength', 'followers_count', 'avg_engagement', 'rating', 'reviews_count', 'completion_rate', 'response_minutes', 'commission_due', 'profile_views', 'search_appearances'),
                'photo' => $i->facePhotoUrl(), 'city' => $i->city?->name, 'categories' => $i->categories->pluck('name'), 'hidden_until' => $i->hidden_until?->toDayDateTimeString(),
                'featured_until' => $i->featured_until?->toDateString(), 'email_verified' => (bool) $i->email_verified_at, 'phone_verified' => (bool) $i->phone_verified_at,
                'joined' => $i->created_at?->toDayDateTimeString(), 'last_active' => $i->last_active_at?->diffForHumans(), 'url' => route('creators.show', $i->username), 'plan' => app(\App\Domain\Settings\Entitlements::class)->planSlug($i)],
            'quality' => feature('authenticity_score') ? app(\App\Domain\Ai\AiService::class)->authenticity($i) : null, 'can_sync' => feature('social_stats'),
            'socials' => $i->socialAccounts->map(fn ($s) => ['platform' => $s->platform, 'handle' => $s->handle, 'url' => $s->url, 'followers' => $s->followers_count, 'er' => $s->engagement_rate, 'verified' => (bool) $s->verified_at, 'proof' => (bool) $s->proof_path]),
            'rates' => $i->rateCards->map(fn ($c) => ['deliverable' => $c->deliverable, 'rate' => $c->rate, 'display' => app(Pricing::class)->display($i, $c->rate), 'active' => $c->is_active]),
            'portfolio' => $i->portfolios->map(fn ($p) => ['id' => $p->id, 'url' => $p->url, 'thumb' => $p->thumbnailUrl(), 'status' => $p->status, 'platform' => $p->platform]),
            'strikes' => $i->strikes->map(fn ($s) => ['id' => $s->id, 'reason' => $s->reason, 'source' => $s->source, 'action' => $s->action, 'active' => $s->is_active, 'at' => $s->created_at?->toDayDateTimeString()]),
            'bookings' => $i->bookings()->latest()->limit(15)->get(['public_id', 'title', 'state', 'quoted_rate', 'created_at'])->map(fn ($b) => [...$b->only('public_id', 'title', 'state', 'quoted_rate'), 'at' => $b->created_at?->toDateString()]),
            'wallet' => ['balance' => $wallet->balance, 'pending' => $wallet->pending],
            'verifications' => $i->verificationsList()->latest()->get(['id', 'type', 'status', 'created_at', 'note']),
            'plans' => Plan::where('audience', 'creator')->orderBy('sort')->get()->map(fn ($p) => ['value' => $p->id, 'label' => $p->t('name')]),
        ]);
    }

    public function update(Request $r, Influencer $influencer)
    {
        $d = $r->validate(['name' => 'required|string|max:80', 'bio' => 'nullable|string|max:1000', 'status_reason' => 'nullable|string|max:255', 'featured_until' => 'nullable|date']);
        $before = $influencer->only(array_keys($d));
        $influencer->update($d);
        $this->audit->log('admin.creator.updated', $influencer, $before, $d);

        return $this->ok('Creator updated.');
    }

    public function act(Request $r, Influencer $influencer, string $action)
    {
        $i = $influencer;
        $reason = (string) $r->input('reason', '');
        $msg = match ($action) {
            'verify' => tap('Verified badge on.', fn () => $i->update(['is_verified' => true, 'verified_at' => now()])),
            'unverify' => tap('Verified badge removed.', fn () => $i->update(['is_verified' => false, 'verified_at' => null])),
            'feature' => tap('Featured.', fn () => $i->update(['is_featured' => true, 'featured_until' => $r->input('until') ?: now()->addDays(30)])),
            'unfeature' => tap('Not featured.', fn () => $i->update(['is_featured' => false, 'featured_until' => null])),
            'hide' => tap('Hidden from search.', fn () => $i->update(['hidden_until' => now()->addDays(max(1, (int) $r->input('days', 7))), 'status_reason' => $reason ?: 'Hidden by admin'])),
            'unhide' => tap('Visible again.', fn () => $i->update(['hidden_until' => null])),
            'suspend' => tap('Suspended.', function () use ($i, $reason) {
                $i->update(['status' => 'suspended', 'status_reason' => $reason ?: 'Suspended by admin']);
                app(Notifier::class)->send($i, 'account.suspended', ['reason' => $reason]);
            }),
            'ban' => tap('Banned.', fn () => $i->update(['status' => 'banned', 'status_reason' => $reason ?: 'Banned by admin'])),
            'activate' => tap('Re-activated.', fn () => $i->update(['status' => 'active', 'status_reason' => null, 'hidden_until' => null])),
            'strike' => tap('Strike issued.', fn () => app(Moderation::class)->strike($i, [], 'admin', $reason ?: 'Policy violation')),
            'trust' => tap('Trust score recomputed.', fn () => app(TrustScore::class)->recompute($i)),
            'trusted' => tap($i->is_trusted ? 'Normal checks back on.' : 'Trusted account.', fn () => $i->forceFill(['is_trusted' => ! $i->is_trusted])->save()),
            'clear-dues' => tap('Dues cleared.', fn () => $i->update(['commission_due' => 0])),
            'ambassador' => tap($i->is_ambassador ? 'Ambassador removed.' : 'Made city ambassador.', fn () => $i->forceFill(['is_ambassador' => ! $i->is_ambassador, 'ambassador_city_id' => $i->is_ambassador ? null : $i->city_id])->save()),
            'sync' => (function () use ($i) {
                $n = $i->socialAccounts->filter(fn ($a) => app(\App\Domain\Growth\SocialStats::class)->sync($a) !== null)->count();

                return $n ? "Updated {$n} account(s)." : 'Nothing updated — check the API key, or the handle.';
            })(),
            'level' => tap('Level recalculated.', fn () => app(\App\Domain\Growth\Levels::class)->recompute($i)),
            'plan' => tap('Plan assigned.', function () use ($i, $r) {
                $plan = Plan::where('audience', 'creator')->findOrFail($r->integer('plan_id'));
                $i->subscriptions()->where('status', 'active')->update(['status' => 'cancelled', 'cancelled_at' => now()]);
                $i->subscriptions()->create(['plan_id' => $plan->id, 'status' => 'active', 'starts_at' => now(), 'ends_at' => $r->input('until') ?: null]);
            }),
            'logout' => tap('All sessions ended.', fn () => $i->forceFill(['remember_token' => null])->save()),
            default => abort(404),
        };
        $this->audit->log('admin.creator.'.$action, $i, null, ['reason' => $reason]);

        return $this->ok($msg);
    }
}
