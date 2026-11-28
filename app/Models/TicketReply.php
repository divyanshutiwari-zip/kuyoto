<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class TicketReply extends Model
{

    protected $table = 'ticket_replies';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_internal' => 'boolean',
        ];
    }

    public function supportTicket(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'support_ticket_id');
    }

    public function author(): \Illuminate\Database\Eloquent\Relations\MorphTo
    {
        return $this->morphTo();
    }
}
