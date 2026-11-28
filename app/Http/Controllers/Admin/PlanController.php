<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** Plans for creators and brands: price, trial, badge, and every limit as an entitlement. */
class PlanController extends Controller
{
    public function index()
    {
        $subs = Subscription::where('status', 'active')->selectRaw('plan_id, COUNT(*) c')->groupBy('plan_id')->pluck('c', 'plan_id');

        return Inertia::render('Admin/Plans', [
            'plans' => Plan::with('entitlements')->orderBy('audience')->orderBy('sort')->get()->map(fn ($p) => [...$p->only('id', 'slug', 'name', 'description', 'audience', 'price', 'interval', 'trial_days', 'badge', 'is_active', 'is_default', 'sort'),
                'entitlements' => $p->entitlements->pluck('value', 'key'), 'subscribers' => (int) ($subs[$p->id] ?? 0)]),
            'catalog' => config('entitlements'), 'locales' => config('kuyoto.locales'),
        ]);
    }

    private function rules(?Plan $p): array
    {
        return ['slug' => ['required', 'alpha_dash', 'max:40', Rule::unique('plans', 'slug')->ignore($p?->id)], 'name' => 'required|array', 'name.en' => 'required|string|max:60', 'name.*' => 'nullable|string|max:60',
            'description' => 'nullable|array', 'description.*' => 'nullable|string|max:400', 'audience' => 'required|in:creator,brand', 'price' => 'required|numeric|min:0', 'interval' => 'required|in:month,year,once',
            'trial_days' => 'required|integer|min:0|max:365', 'badge' => 'nullable|string|max:20', 'is_active' => 'boolean', 'is_default' => 'boolean', 'sort' => 'nullable|integer',
            'entitlements' => 'nullable|array', 'entitlements.*' => 'nullable|string|max:60'];
    }

    private function save(Plan $p, array $d): void
    {
        DB::transaction(function () use ($p, $d) {
            $p->fill([...collect($d)->except('entitlements', 'price')->all(), 'price' => (int) round($d['price'] * 100), 'name' => array_filter($d['name']), 'description' => array_filter($d['description'] ?? [])])->save();
            if (! empty($d['is_default'])) {
                Plan::where('audience', $p->audience)->whereKeyNot($p->id)->update(['is_default' => false]);
            }
            $allowed = array_keys(config('entitlements.'.$p->audience, []));
            foreach ((array) ($d['entitlements'] ?? []) as $k => $v) {
                if (! in_array($k, $allowed, true)) {
                    continue;
                }
                $v === null || $v === '' ? $p->entitlements()->where('key', $k)->delete() : $p->entitlements()->updateOrCreate(['key' => $k], ['value' => (string) $v]);
            }
        });
        Cache::forget('plan.'.$p->id);
        Cache::forget('plan.default.creator');
        Cache::forget('plan.default.brand');
        app(Audit::class)->log('plan.saved', $p);
    }

    public function update(Request $r, Plan $plan)
    {
        $this->save($plan, $r->validate($this->rules($plan)));

        return $this->ok('Plan saved.');
    }

    public function store(Request $r)
    {
        $this->save(new Plan, $r->validate($this->rules(null)));

        return $this->ok('Plan created.');
    }
}
