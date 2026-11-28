<?php

use App\Models\Conversation;
use Illuminate\Support\Facades\Broadcast;

// Private chat channel: only the two participants of a conversation.
Broadcast::channel('conversation.{publicId}', function ($user, string $publicId) {
    $c = Conversation::where('public_id', $publicId)->first();
    if (! $c) {
        return false;
    }

    return ($user instanceof \App\Models\User && $c->user_id === $user->id)
        || ($user instanceof \App\Models\Influencer && $c->influencer_id === $user->id);
}, ['guards' => ['web', 'influencer']]);
