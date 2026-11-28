<?php

namespace App\Domain\Audit;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Influencer;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class Audit
{
    public function log(string $action, ?Model $subject = null, ?array $before = null, ?array $after = null, ?object $actor = null): AuditLog
    {
        $actor ??= actor();
        $r = app()->runningInConsole() ? null : request();

        return AuditLog::create([
            'actor_type' => match (true) { $actor instanceof Admin => 'admin', $actor instanceof Influencer => 'creator', $actor instanceof User => 'brand', default => 'system' },
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'before' => $before, 'after' => $after,
            'ip' => $r?->ip(), 'user_agent' => substr((string) $r?->userAgent(), 0, 250),
        ]);
    }
}
