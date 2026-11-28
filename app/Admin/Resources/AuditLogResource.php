<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogResource extends Resource
{
    public static string $model = \App\Models\AuditLog::class;
    public static string $label = 'Audit log';
    public static string $singular = 'Entry';
    public static string $icon = 'fa-clipboard-list';
    public static string $permission = 'system';
    public static string $group = 'System';
    public static array $searchable = ['action', 'ip'];
    public static bool $readOnly = true;
    public static int $perPage = 50;

    public function fields(): array
    {
        return [['name' => 'action', 'type' => 'readonly', 'label' => 'Action'],
            ['name' => 'actor', 'type' => 'readonly', 'label' => 'By', 'value' => fn ($m) => $m->actor_type.' #'.$m->actor_id],
            ['name' => 'subject', 'type' => 'readonly', 'label' => 'Subject', 'value' => fn ($m) => $m->subject_type.' #'.$m->subject_id],
            ['name' => 'before', 'type' => 'readonly', 'label' => 'Before', 'value' => fn ($m) => json_encode($m->before, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)],
            ['name' => 'after', 'type' => 'readonly', 'label' => 'After', 'value' => fn ($m) => json_encode($m->after, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)],
            ['name' => 'ip', 'type' => 'readonly', 'label' => 'IP'], ['name' => 'user_agent', 'type' => 'readonly', 'label' => 'Device']];
    }

    public function columns(): array
    {
        return [['name' => 'created_at', 'label' => 'When', 'type' => 'datetime'], ['name' => 'action', 'label' => 'Action', 'type' => 'code'],
            ['name' => 'actor', 'label' => 'By', 'value' => fn ($m) => $m->actor_type ? $m->actor_type.' #'.$m->actor_id : 'system'],
            ['name' => 'subject', 'label' => 'On', 'value' => fn ($m) => $m->subject_type ? $m->subject_type.' #'.$m->subject_id : '—'], ['name' => 'ip', 'label' => 'IP']];
    }

    public function filters(): array
    {
        return [['name' => 'actor_type', 'label' => 'Actor', 'options' => self::enum(['admin', 'user', 'influencer'])]];
    }
}
