<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Ads\AdService;
use App\Domain\Audit\Audit;
use App\Domain\Cms\HtmlSanitizer;
use App\Domain\Notify\Notifier;
use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\BlogPost;
use App\Models\SponsoredPostOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

/** Self-serve ads (brands & creators pay, admin approves) + sponsored blog posts. */
class AdController extends Controller
{
    public function index(Request $r)
    {
        $status = $r->query('status', 'in_review');

        return Inertia::render('Admin/Ads/Index', [
            'status' => $status,
            'items' => Ad::with(['adSlot:id,name,key', 'advertiser'])->when($status !== 'all', fn ($q) => $q->where('status', $status))->latest()->paginate(24)->withQueryString()
                ->through(fn (Ad $a) => ['id' => $a->public_id, 'title' => $a->title, 'image' => media_url($a->image_path), 'mobile' => media_url($a->image_mobile_path), 'url' => $a->target_url, 'slot' => $a->adSlot?->name,
                    'from' => $a->starts_on?->toDateString(), 'to' => $a->ends_on?->toDateString(), 'budget' => $a->budget, 'spent' => $a->spent, 'status' => $a->status, 'impressions' => $a->impressions, 'clicks' => $a->clicks,
                    'ctr' => $a->impressions ? round($a->clicks / $a->impressions * 100, 2) : 0, 'advertiser' => ['type' => $a->advertiser_type, 'name' => $a->advertiser?->business_name ?: $a->advertiser?->name], 'reason' => $a->rejection_reason, 'targeting' => $a->targeting]),
            'counts' => Ad::selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function act(Request $r, Ad $ad, string $action, AdService $ads)
    {
        $admin = $r->user('admin');
        match ($action) {
            'approve' => $ads->approve($ad, $admin),
            'reject' => $ads->reject($ad, (string) $r->validate(['reason' => 'required|string|max:255'])['reason'], $admin),
            'pause' => $ad->update(['status' => 'paused']),
            'resume' => $ad->update(['status' => 'approved']),
        };
        app(Audit::class)->log('ads.'.$action, $ad);

        return $this->ok('Ad '.$action.'d.');
    }

    public function sponsored(Request $r)
    {
        $status = $r->query('status', 'in_review');

        return Inertia::render('Admin/Ads/Sponsored', [
            'status' => $status,
            'items' => SponsoredPostOrder::with(['sponsoredPostPackage', 'buyer'])->when($status !== 'all', fn ($q) => $q->where('status', $status))->latest()->paginate(20)->withQueryString()
                ->through(fn ($o) => ['id' => $o->public_id, 'title' => $o->title, 'body' => $o->body, 'target' => $o->target_url, 'status' => $o->status, 'package' => $o->sponsoredPostPackage?->t('name'),
                    'rel' => $o->sponsoredPostPackage?->link_rel, 'buyer' => $o->buyer?->business_name ?: $o->buyer?->name, 'note' => $o->admin_note, 'post' => $o->blog_post_id ? route('admin.blog.edit', $o->blog_post_id) : null, 'at' => $o->created_at?->diffForHumans()]),
        ]);
    }

    public function sponsoredAct(Request $r, SponsoredPostOrder $order, string $action)
    {
        $note = (string) $r->input('note', '');
        if ($action === 'reject') {
            $order->update(['status' => 'rejected', 'admin_note' => $note ?: 'Rejected']);
        } elseif ($action === 'approve') {
            $order->update(['status' => 'approved', 'admin_note' => $note ?: null]);
        } else { // publish → creates a draft blog post marked sponsored, admin finalises in the editor
            $rel = $order->sponsoredPostPackage?->link_rel === 'dofollow' ? 'noopener' : ($order->sponsoredPostPackage?->link_rel ?? 'sponsored').' noopener';
            $body = HtmlSanitizer::clean((string) $order->body);
            $body = preg_replace('/<a\s+(?![^>]*rel=)/i', '<a rel="'.$rel.'" ', $body);
            $post = BlogPost::create(['slug' => Str::slug($order->title).'-'.Str::lower(Str::random(4)), 'title' => ['en' => $order->title], 'body' => ['en' => $body], 'status' => 'draft',
                'is_sponsored' => true, 'sponsor_name' => $order->buyer?->business_name ?: $order->buyer?->name, 'allow_comments' => false]);
            $order->update(['status' => 'published', 'blog_post_id' => $post->id]);
            app(Notifier::class)->send($order->buyer, 'sponsored.published', ['title' => $order->title]);

            return redirect()->route('admin.blog.edit', $post)->with('success', 'Draft created — review & publish.');
        }
        if ($order->buyer) {
            app(Notifier::class)->send($order->buyer, 'sponsored.'.$action, ['title' => $order->title, 'note' => $note]);
        }

        return $this->ok('Order '.$action.'d.');
    }
}
