<?php

namespace App\Http\Controllers\Shared;

use App\Domain\Ads\AdService;
use App\Domain\Media\MediaService;
use App\Domain\Payments\PaymentService;
use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\AdSlot;
use App\Models\Category;
use App\Models\SponsoredPostOrder;
use App\Models\SponsoredPostPackage;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** D3: brands AND creators buy ads (banner slots, featured boosts) + sponsored blog posts. Admin approves. */
class AdController extends Controller
{
    use ResolvesActor;

    public function __construct(private readonly AdService $ads) {}

    public function index(Request $r)
    {
        $me = $this->actor($r);
        $aud = $this->area($r);

        return Inertia::render('App/Ads/Index', [
            'enabled' => feature('ads_enabled') && in_array($aud, (array) setting('ads.who_can_buy', ['brand', 'creator']), true),
            'ads' => Ad::with('adSlot:id,name,placement')->where('advertiser_type', $me->getMorphClass())->where('advertiser_id', $me->id)->latest()->get()
                ->map(fn ($a) => ['id' => $a->public_id, 'title' => $a->title, 'image' => media_url($a->image_path), 'slot' => $a->adSlot?->name, 'status' => $a->status, 'from' => $a->starts_on?->toDateString(), 'to' => $a->ends_on?->toDateString(),
                    'budget' => $a->budget, 'spent' => $a->spent, 'impressions' => $a->impressions, 'clicks' => $a->clicks, 'ctr' => $a->impressions ? round($a->clicks / $a->impressions * 100, 2) : 0, 'reason' => $a->rejection_reason]),
            'packages' => SponsoredPostPackage::where('is_active', true)->whereIn('audience', ['all', $aud])->get()->map(fn ($p) => ['id' => $p->id, 'slug' => $p->slug, 'name' => $p->t('name'), 'description' => $p->t('description'), 'price' => $p->price, 'links' => $p->links, 'words' => $p->word_limit, 'days' => $p->turnaround_days]),
            'orders' => SponsoredPostOrder::with('sponsoredPostPackage')->where('buyer_type', $me->getMorphClass())->where('buyer_id', $me->id)->latest()->get()->map(fn ($o) => ['id' => $o->public_id, 'title' => $o->title, 'status' => $o->status, 'package' => $o->sponsoredPostPackage?->t('name'), 'note' => $o->admin_note]),
            'area' => $aud,
        ]);
    }

    public function create(Request $r)
    {
        return Inertia::render('App/Ads/Create', [
            'slots' => AdSlot::where('is_active', true)->orderBy('sort')->get()->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'placement' => $s->placement, 'size' => $s->size_hint, 'model' => $s->pricing_model, 'price' => $s->price,
                'running' => Ad::serving()->where('ad_slot_id', $s->id)->count(), 'max' => $s->max_active]),
            'categories' => Category::where('is_active', true)->whereNull('parent_id')->orderBy('sort')->get(['id', 'name']),
            'area' => $this->area($r), 'guidelines' => setting('ads.guidelines_'.app()->getLocale()) ?: setting('ads.guidelines_en'),
        ]);
    }

    public function store(Request $r, MediaService $media)
    {
        $me = $this->actor($r);
        $d = $r->validate(['ad_slot_id' => 'required|exists:ad_slots,id', 'title' => 'required|string|max:80', 'target_url' => 'required|url|starts_with:https://,http://|max:255',
            'image' => 'required|image|max:4096', 'image_mobile' => 'nullable|image|max:4096', 'starts_on' => 'required|date|after_or_equal:today', 'ends_on' => 'required|date|after_or_equal:starts_on',
            'budget' => 'nullable|numeric|min:0', 'cities' => 'nullable|array|max:20', 'cities.*' => 'integer|exists:locations,id', 'categories' => 'nullable|array|max:10', 'categories.*' => 'integer|exists:categories,id']);
        $slot = AdSlot::where('is_active', true)->findOrFail($d['ad_slot_id']);
        $img = $media->image($r->file('image'), 'ads', 1600, $me, false, false);
        $mob = $r->file('image_mobile') ? $media->image($r->file('image_mobile'), 'ads', 900, $me, false, false) : null;
        $ad = $this->ads->create($me, $slot, ['title' => strip_tags($d['title']), 'target_url' => $d['target_url'], 'image_path' => $img, 'image_mobile_path' => $mob,
            'starts_on' => $d['starts_on'], 'ends_on' => $d['ends_on'], 'budget' => (int) round(((float) ($d['budget'] ?? 0)) * 100),
            'targeting' => array_filter(['cities' => $d['cities'] ?? [], 'categories' => $d['categories'] ?? []])]);

        return redirect($this->r($r, 'ads'))->with('success', __('ui.ads.created'))->with('data', ['pay' => $ad->public_id]);
    }

    public function pay(Request $r, Ad $ad, PaymentService $payments)
    {
        $me = $this->actor($r);
        $this->own($ad->advertiser_type === $me->getMorphClass() && $ad->advertiser_id === $me->id);
        abort_unless($ad->status === 'pending_payment', 422);
        if ($r->boolean('use_credit') && $this->ads->payWithCredits($ad)) {
            return $this->ok(__('ui.ads.paid_with_credit'));
        }

        return response()->json($payments->start($ad, $me, $ad->budget));
    }

    public function toggle(Request $r, Ad $ad)
    {
        $me = $this->actor($r);
        $this->own($ad->advertiser_type === $me->getMorphClass() && $ad->advertiser_id === $me->id);
        abort_unless(in_array($ad->status, ['approved', 'paused'], true), 422);
        $ad->update(['status' => $ad->status === 'approved' ? 'paused' : 'approved']);

        return $this->ok($ad->status === 'paused' ? __('ui.ads.paused') : __('ui.ads.resumed'));
    }

    public function orderPost(Request $r, SponsoredPostPackage $package, PaymentService $payments)
    {
        $me = $this->actor($r);
        abort_unless($package->is_active && in_array($package->audience, ['all', $this->area($r)], true), 404);
        $d = $r->validate(['title' => 'required|string|max:140', 'body' => 'required|string|max:'.($package->word_limit * 10), 'target_url' => 'required|url|max:255']);
        abort_if(str_word_count(strip_tags($d['body'])) > $package->word_limit, 422, __('ui.ads.too_long', ['n' => $package->word_limit]));
        abort_if(substr_count(strtolower($d['body']), '<a ') > $package->links, 422, __('ui.ads.too_many_links', ['n' => $package->links]));
        $o = SponsoredPostOrder::create(['sponsored_post_package_id' => $package->id, 'buyer_type' => $me->getMorphClass(), 'buyer_id' => $me->id, 'title' => strip_tags($d['title']),
            'body' => \App\Domain\Cms\HtmlSanitizer::clean($d['body']), 'target_url' => $d['target_url'], 'status' => 'pending_payment']);

        return response()->json($payments->start($o, $me, $package->price));
    }
}
