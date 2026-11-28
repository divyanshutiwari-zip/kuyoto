<?php

namespace App\Http\Controllers\Shared;

use App\Domain\Chat\Chat;
use App\Domain\Media\MediaService;
use App\Domain\Settings\Entitlements;
use App\Domain\Verification\VerificationRules;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Influencer;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** In-app chat (Reverb realtime with polling fallback). Contact details auto-masked; files private. */
class ChatController extends Controller
{
    use ResolvesActor;

    public function __construct(private readonly Chat $chat) {}

    private function list(Request $r)
    {
        $me = $this->actor($r);
        $col = $me instanceof User ? 'user_id' : 'influencer_id';
        $readCol = $me instanceof User ? 'user_last_read_at' : 'influencer_last_read_at';

        return Conversation::where($col, $me->id)->with(['user:id,name,business_name,logo_path', 'influencer:id,name,username,face_photo_path', 'booking:id,public_id,title,state',
            'messages' => fn ($q) => $q->latest('id')->limit(1)])->orderByDesc('last_message_at')->limit(100)->get()
            ->map(function (Conversation $c) use ($me, $readCol) {
                $other = $me instanceof User ? ['name' => $c->influencer?->name, 'sub' => '@'.$c->influencer?->username, 'avatar' => $c->influencer?->facePhotoUrl()]
                    : ['name' => $c->user?->business_name ?: $c->user?->name, 'sub' => $c->user?->name, 'avatar' => $c->user?->logoUrl()];
                $last = $c->messages->first();

                return ['id' => $c->public_id, 'other' => $other, 'booking' => $c->booking ? ['id' => $c->booking->public_id, 'title' => $c->booking->title, 'state' => $c->booking->state] : null,
                    'last' => $last ? ['body' => $last->body ?? ($last->attachment_name ? '[file] '.$last->attachment_name : ''), 'mine' => $last->sender_type === ($me instanceof User ? 'brand' : 'creator'), 'at' => $last->created_at?->toIso8601String()] : null,
                    'unread' => $last && $last->sender_type !== ($me instanceof User ? 'brand' : 'creator') && (! $c->{$readCol} || $c->{$readCol}->lt($last->created_at))];
            });
    }

    /** Creator's auto-reply + saved replies (flag `auto_reply`). */
    private function replies(object $me): ?array
    {
        return $me instanceof \App\Models\Influencer && feature('auto_reply', $me)
            ? ['auto' => (string) ($me->dashboard_prefs['auto_reply'] ?? ''), 'quick' => array_values((array) ($me->dashboard_prefs['quick_replies'] ?? []))] : null;
    }

    public function index(Request $r)
    {
        return Inertia::render('App/Chat', ['conversations' => $this->list($r), 'active' => null, 'messages' => [], 'area' => $this->area($r), 'replies' => $this->replies($this->actor($r))]);
    }

    public function show(Request $r, Conversation $conversation)
    {
        $me = $this->actor($r);
        $this->own($conversation->involves($me));
        $conversation->update([$me instanceof User ? 'user_last_read_at' : 'influencer_last_read_at' => now()]);
        $mine = $me instanceof User ? 'brand' : 'creator';
        $msgs = $conversation->messages()->latest('id')->limit(80)->get()->reverse()->values()->map(fn ($m) => ['mine' => $m->sender_type === $mine] + $this->chat->present($m));
        $conversation->load(['booking:id,public_id,title,state', 'user:id,name,business_name,logo_path', 'influencer:id,name,username,face_photo_path']);

        return Inertia::render('App/Chat', ['conversations' => $this->list($r), 'messages' => $msgs, 'area' => $this->area($r),
            'active' => ['id' => $conversation->public_id, 'booking' => $conversation->booking ? ['id' => $conversation->booking->public_id, 'title' => $conversation->booking->title, 'state' => $conversation->booking->state, 'paid' => $conversation->booking->isPaid()] : null,
                'other' => $me instanceof User ? ['name' => $conversation->influencer?->name, 'avatar' => $conversation->influencer?->facePhotoUrl(), 'url' => route('creators.show', $conversation->influencer?->username ?? '_')]
                    : ['name' => $conversation->user?->business_name ?: $conversation->user?->name, 'avatar' => $conversation->user?->logoUrl(), 'url' => null],
                'notice' => setting('trust.chat_notice_'.app()->getLocale()) ?: __('ui.chat.notice')],
            'replies' => $this->replies($me)]);
    }

    public function poll(Request $r, Conversation $conversation)
    {
        $me = $this->actor($r);
        $this->own($conversation->involves($me));
        $mine = $me instanceof User ? 'brand' : 'creator';
        $msgs = $conversation->messages()->where('id', '>', (int) $r->query('after', 0))->orderBy('id')->limit(100)->get()->map(fn ($m) => ['mine' => $m->sender_type === $mine] + $this->chat->present($m));
        if ($msgs->isNotEmpty()) {
            $conversation->update([$me instanceof User ? 'user_last_read_at' : 'influencer_last_read_at' => now()]);
        }

        return response()->json(['messages' => $msgs]);
    }

    public function send(Request $r, Conversation $conversation, MediaService $media)
    {
        $me = $this->actor($r);
        $this->own($conversation->involves($me));
        $r->validate(['body' => 'nullable|required_without:file|string|max:4000', 'file' => 'nullable|file|max:'.((int) setting('media.chat_max_kb', 10240)).'|mimes:jpg,jpeg,png,webp,pdf']);
        $path = $name = null;
        if ($f = $r->file('file')) {
            $path = $media->document($f, 'chat/'.$conversation->id);
            $name = mb_substr($f->getClientOriginalName(), 0, 120);
        }
        $m = $this->chat->send($me, $conversation, $r->input('body'), $path, $name);

        return response()->json(['message' => ['mine' => true] + $this->chat->present($m)]);
    }

    /** Brand starts a pre-booking chat (plan entitlement + verification rule `chat.start`). */
    public function start(Request $r, string $username)
    {
        $brand = $r->user('web');
        $c = Influencer::public()->where('username', $username)->firstOrFail();
        if ($missing = app(VerificationRules::class)->missing($brand, 'chat.start')) {
            return redirect()->route('brand.verification')->with('error', __('ui.verify.needed', ['what' => implode(', ', $missing)]));
        }
        $ent = app(Entitlements::class);
        if (! $ent->allows($brand, 'chat.before_booking') && ! setting('commerce.chat_before_booking_free', true)) {
            return redirect()->route('brand.plan')->with('error', __('ui.plan.upgrade_chat'));
        }
        $conv = Conversation::firstOrCreate(['user_id' => $brand->id, 'influencer_id' => $c->id, 'booking_id' => null], ['last_message_at' => now()]);
        if ($conv->wasRecentlyCreated) {
            $this->chat->autoReply($conv);
        }

        return redirect()->route('brand.chat.show', $conv);
    }
}
