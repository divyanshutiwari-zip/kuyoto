<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Referral;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReferralController extends Controller
{
    use ResolvesActor;

    public function index(Request $r)
    {
        $me = $this->actor($r);
        $rows = Referral::where('referrer_type', $me->getMorphClass())->where('referrer_id', $me->id)->latest()->get();

        return Inertia::render('App/Referral', [
            'code' => $me->referral_code, 'link' => url(($this->area($r) === 'creator' ? '/creator/register' : '/register').'?ref='.$me->referral_code),
            'stats' => ['joined' => $rows->count(), 'qualified' => $rows->whereIn('status', ['qualified', 'rewarded'])->count(), 'earned' => (int) $rows->sum('reward')],
            'rows' => $rows->take(50)->map(fn ($x) => ['status' => $x->status, 'reward' => $x->reward, 'type' => $x->referred_type, 'at' => $x->created_at?->toDateString()])->values(),
            'rules' => ['reward_referrer' => (int) setting('growth.referral_reward_referrer', 10000), 'reward_friend' => (int) setting('growth.referral_reward_friend', 10000), 'text' => setting('growth.referral_rules_'.app()->getLocale()) ?: setting('growth.referral_rules_en')],
            'area' => $this->area($r),
            'contest' => $this->contest($this->area($r), $me),
        ]);
    }

    /** Running referral contest (flag `referral_contest`): top referrers in the contest window. */
    private function contest(string $area, object $me): ?array
    {
        if (! feature('referral_contest', $me)) {
            return null;
        }
        $c = \App\Models\ReferralContest::where('is_active', true)->whereIn('audience', [$area, 'all'])->where('starts_at', '<=', now())->where('ends_at', '>=', now())->orderBy('ends_at')->first();
        if (! $c) {
            return null;
        }
        $type = $me->getMorphClass();
        $top = Referral::where('referrer_type', $type)->whereBetween('created_at', [$c->starts_at, $c->ends_at])->selectRaw('referrer_id, COUNT(*) n')->groupBy('referrer_id')->orderByDesc('n')->limit(10)->get();
        $names = $me::whereIn('id', $top->pluck('referrer_id'))->pluck('name', 'id');

        return ['name' => $c->name, 'ends' => $c->ends_at->toFormattedDateString(), 'prizes' => array_values((array) $c->prizes),
            'top' => $top->values()->map(fn ($x, $i) => ['rank' => $i + 1, 'name' => \Illuminate\Support\Str::of((string) ($names[$x->referrer_id] ?? '—'))->before(' ')->append(' ')->append(mb_substr((string) \Illuminate\Support\Str::of((string) ($names[$x->referrer_id] ?? ''))->after(' '), 0, 1))->trim()->value(), 'count' => (int) $x->n, 'me' => (int) $x->referrer_id === (int) $me->id]),
            'mine' => (int) Referral::where('referrer_type', $type)->where('referrer_id', $me->id)->whereBetween('created_at', [$c->starts_at, $c->ends_at])->count()];
    }
}
