<?php

namespace App\Domain\Chat;

use App\Domain\Moderation\Moderation;
use App\Domain\Notify\Notifier;
use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Influencer;
use App\Models\Message;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/** Chat with contact masking/blocking; repeated attempts by a creator trigger strikes. */
class Chat
{
    public function send(User|Influencer $from, Conversation $c, ?string $body, ?string $attachment = null, ?string $attachmentName = null): Message
    {
        abort_unless($c->involves($from), 404);
        $body = trim((string) $body);
        $findings = $body !== '' ? app(Moderation::class)->findings($body) : [];
        $flagged = $findings !== [];
        $unlocked = $c->booking_id && $c->booking?->isPaid();
        if ($flagged && ! ($unlocked && feature('chat_allow_contact_after_paid'))) {
            if (setting('trust.chat_mode', 'mask') === 'block') {
                $this->maybeStrike($from, $findings);
                throw ValidationException::withMessages(['body' => __('ui.chat.blocked')]);
            }
            $body = app(Moderation::class)->scanner()->mask($body);
            $this->maybeStrike($from, $findings);
        }
        $m = $c->messages()->create(['sender_type' => $from instanceof User ? 'brand' : 'creator', 'sender_id' => $from->id, 'body' => $body ?: null,
            'attachment_path' => $attachment, 'attachment_name' => $attachmentName, 'is_flagged' => $flagged, 'flag_reason' => $flagged ? json_encode($findings) : null]);
        $c->update(['last_message_at' => now()] + ($from instanceof User ? ['user_last_read_at' => now()] : ['influencer_last_read_at' => now()]));
        if ($from instanceof Influencer) {
            $this->trackResponseTime($from, $c);
        }
        try {
            broadcast(new MessageSent($c->public_id, $this->present($m)))->toOthers();
        } catch (\Throwable) {
            // polling fallback
        }
        $to = $from instanceof User ? $c->influencer : $c->user;
        feature('chat') && app(Notifier::class)->send($to, 'chat.message', ['from' => $from instanceof User ? ($from->business_name ?: $from->name) : $from->name,
            'preview' => $body !== '' ? \Illuminate\Support\Str::limit($body, 80) : '[file] '.($attachmentName ?: __('ui.chat.attachment')),
            'url' => $from instanceof User ? route('creator.chat.show', $c) : route('brand.chat.show', $c)]);

        return $m;
    }

    private function maybeStrike(User|Influencer $from, array $findings): void
    {
        if (! $from instanceof Influencer) {
            return;
        }
        $recent = Message::where('sender_type', 'creator')->where('sender_id', $from->id)->where('is_flagged', true)->where('created_at', '>', now()->subDays(7))->count();
        if ($recent + 1 >= (int) setting('trust.chat_attempts_before_strike', 3)) {
            app(Moderation::class)->strike($from, $findings, 'chat');
        }
    }

    private function trackResponseTime(Influencer $c, Conversation $conv): void
    {
        $lastBrand = $conv->messages()->where('sender_type', 'brand')->latest('id')->first();
        $prevCreator = $conv->messages()->where('sender_type', 'creator')->where('id', '<', PHP_INT_MAX)->latest('id')->skip(1)->first();
        if ($lastBrand && (! $prevCreator || $prevCreator->id < $lastBrand->id)) {
            $mins = (int) $lastBrand->created_at->diffInMinutes(now());
            $c->forceFill(['response_minutes' => $c->response_minutes === null ? $mins : (int) round($c->response_minutes * 0.7 + $mins * 0.3)])->saveQuietly();
        }
    }

    /** Creator's saved welcome message, sent once when a brand opens a new conversation (flag `auto_reply`). */
    public function autoReply(Conversation $c): void
    {
        $creator = $c->influencer;
        $text = trim((string) ($creator?->dashboard_prefs['auto_reply'] ?? ''));
        if (! feature('chat') || ! $creator || $text === '' || ! feature('auto_reply', $creator) || $c->messages()->where('sender_type', 'creator')->exists()) {
            return;
        }
        rescue(fn () => $this->send($creator, $c, $text), null, false);
    }

    public function present(Message $m): array
    {
        return ['id' => $m->id, 'mine' => null, 'sender' => $m->sender_type, 'body' => $m->body, 'attachment' => $m->attachment_path ? route('chat.attachment', $m) : null,
            'attachment_name' => $m->attachment_name, 'flagged' => $m->is_flagged, 'at' => $m->created_at->toIso8601String()];
    }
}
