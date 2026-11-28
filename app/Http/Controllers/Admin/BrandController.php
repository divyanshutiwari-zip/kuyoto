<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Ledger\Wallets;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BrandController extends Controller
{
    public function __construct(private readonly Audit $audit) {}

    public function index(Request $r)
    {
        $q = User::query()->with('city:id,name')->withCount('bookings');
        if ($s = trim((string) $r->query('q'))) {
            $like = '%'.addcslashes($s, '%_').'%';
            $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('business_name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('gstin', 'like', $like));
        }
        $q->when($r->query('status'), fn ($w, $v) => $w->where('status', $v))->when($r->query('type'), fn ($w, $v) => $w->where('brand_type', $v));
        $page = $q->latest()->paginate(30)->withQueryString();

        return Inertia::render('Admin/Brands/Index', [
            'items' => $page->through(fn (User $u) => ['id' => $u->public_id, 'name' => $u->name, 'business' => $u->business_name, 'email' => $u->email, 'phone' => $u->phone, 'type' => $u->brand_type,
                'city' => $u->city?->name, 'status' => $u->status, 'bookings' => $u->bookings_count, 'logo' => $u->logoUrl(), 'joined' => $u->created_at?->toDateString(), 'active' => $u->last_active_at?->diffForHumans()]),
            'filters' => $r->only('q', 'status', 'type'),
            'counts' => ['all' => User::count(), 'active' => User::where('status', 'active')->count(), 'suspended' => User::where('status', 'suspended')->count()],
        ]);
    }

    public function show(User $user)
    {
        $user->load('city');
        $w = app(Wallets::class)->for($user);

        return Inertia::render('Admin/Brands/Show', [
            'brand' => [...$user->only('public_id', 'name', 'business_name', 'email', 'phone', 'brand_type', 'gstin', 'website', 'status', 'status_reason', 'marketing_consent', 'is_trusted'),
                'logo' => $user->logoUrl(), 'city' => $user->city?->name, 'joined' => $user->created_at?->toDayDateTimeString(), 'last_active' => $user->last_active_at?->diffForHumans(),
                'email_verified' => (bool) $user->email_verified_at, 'phone_verified' => (bool) $user->phone_verified_at, 'plan' => app(\App\Domain\Settings\Entitlements::class)->planSlug($user)],
            'bookings' => $user->bookings()->with('influencer:id,name,username')->latest()->limit(20)->get()->map(fn ($b) => ['id' => $b->public_id, 'title' => $b->title, 'state' => $b->state, 'amount' => $b->quoted_rate, 'creator' => $b->influencer?->name, 'at' => $b->created_at?->toDateString()]),
            'campaigns' => $user->campaigns()->latest()->limit(10)->get(['public_id', 'title', 'status', 'applications_count']),
            'wallet' => ['balance' => $w->balance, 'pending' => $w->pending, 'transactions' => $w->transactions()->latest()->limit(15)->get(['type', 'amount', 'reason', 'balance_after', 'created_at'])],
            'plans' => Plan::where('audience', 'brand')->orderBy('sort')->get()->map(fn ($p) => ['value' => $p->id, 'label' => $p->t('name')]),
        ]);
    }

    public function act(Request $r, User $user, string $action)
    {
        $reason = (string) $r->input('reason', '');
        $msg = match ($action) {
            'trusted' => tap($user->is_trusted ? 'Normal checks back on.' : 'Trusted: no fake-booking limits for this account.', fn () => $user->forceFill(['is_trusted' => ! $user->is_trusted])->save()),
            'suspend' => tap('Suspended.', fn () => $user->update(['status' => 'suspended', 'status_reason' => $reason ?: 'Suspended by admin'])),
            'ban' => tap('Banned.', fn () => $user->update(['status' => 'banned', 'status_reason' => $reason ?: 'Banned by admin'])),
            'activate' => tap('Re-activated.', fn () => $user->update(['status' => 'active', 'status_reason' => null])),
            'verify-gst' => tap('GST marked verified.', fn () => $user->verificationsList()->create(['type' => 'gst', 'status' => 'approved', 'reviewed_by' => $r->user('admin')->id, 'reviewed_at' => now(), 'data' => ['gstin' => $user->gstin]])),
            'plan' => tap('Plan assigned.', function () use ($user, $r) {
                $plan = Plan::where('audience', 'brand')->findOrFail($r->integer('plan_id'));
                $user->subscriptions()->where('status', 'active')->update(['status' => 'cancelled', 'cancelled_at' => now()]);
                $user->subscriptions()->create(['plan_id' => $plan->id, 'status' => 'active', 'starts_at' => now(), 'ends_at' => $r->input('until') ?: null]);
            }),
            'logout' => tap('All sessions ended.', fn () => $user->forceFill(['remember_token' => null])->save()),
            default => abort(404),
        };
        $this->audit->log('admin.brand.'.$action, $user, null, ['reason' => $reason]);

        return $this->ok($msg);
    }
}
