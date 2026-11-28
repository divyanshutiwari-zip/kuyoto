<?php

namespace App\Domain\Notify;

use Illuminate\Support\Facades\Cache;

/**
 * Live updates without hammering the database.
 * Every notification bumps a tiny cache counter for that person. Open tabs ask "anything new?"
 * every ~20 s with the counter they last saw; when it hasn't moved the answer comes from cache only (no DB query).
 */
class Pulse
{
    public function key(object $who): string
    {
        return 'pulse.'.$who->getMorphClass().'.'.$who->getKey();
    }

    public function version(object $who): int
    {
        return (int) Cache::get($this->key($who), 1);
    }

    public function bump(object $who): void
    {
        $k = $this->key($who);
        Cache::add($k, 1, now()->addDays(7));
        Cache::increment($k);
    }

    /** Payload for the poll; null = nothing changed since $seen. */
    public function since(object $who, int $seen, ?string $afterId = null): ?array
    {
        $v = $this->version($who);
        if ($seen === $v) {
            return null;
        }
        $q = $who->notifications()->latest()->limit(5);
        $items = $q->get()->filter(fn ($n) => ! $afterId || strcmp((string) $n->created_at?->format('U.u'), $afterId) > 0)
            ->map(fn ($n) => ['id' => $n->id, 'event' => $n->data['event'] ?? '', 'title' => $n->data['title'] ?? '', 'body' => $n->data['body'] ?? '', 'url' => $n->data['url'] ?? null,
                'ts' => (string) $n->created_at?->format('U.u'), 'read' => (bool) $n->read_at])->values();

        return ['v' => $v, 'unread' => $who->unreadNotifications()->count(), 'items' => $items, 'latest' => $items->first()['ts'] ?? $afterId];
    }
}
