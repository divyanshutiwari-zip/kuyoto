<?php

namespace App\Models\Concerns;

trait ConversationLogic
{
    public function involves(object $actor): bool
    {
        return ($actor instanceof \App\Models\User && $actor->id === $this->user_id)
            || ($actor instanceof \App\Models\Influencer && $actor->id === $this->influencer_id);
    }
}
