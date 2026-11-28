<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class BlacklistResource extends Resource
{
    public static string $model = \App\Models\BlacklistEntry::class;
    public static string $label = 'Blocklist';
    public static string $singular = 'Blocked value';
    public static string $icon = 'fa-ban';
    public static string $permission = 'trust';
    public static ?string $editAbility = 'trust.act';
    public static string $group = 'Trust & safety';
    public static array $searchable = ['value', 'reason'];

    public function fields(): array
    {
        return [['name' => 'type', 'type' => 'select', 'label' => 'Type', 'rules' => 'required|in:email,email_domain,phone,ip,word,handle', 'col' => 'half',
            'options' => self::enum(['email' => 'Email', 'email_domain' => 'Email domain (disposable)', 'phone' => 'Phone', 'ip' => 'IP address', 'word' => 'Chat phrase (contact bypass)', 'handle' => 'Instagram/YouTube handle'])],
            ['name' => 'value', 'type' => 'text', 'label' => 'Value', 'rules' => 'required|max:190', 'col' => 'half'], ['name' => 'reason', 'type' => 'text', 'label' => 'Reason', 'rules' => 'nullable|max:190']];
    }

    public function columns(): array
    {
        return [['name' => 'type', 'label' => 'Type', 'type' => 'badge'], ['name' => 'value', 'label' => 'Value', 'type' => 'code'], ['name' => 'reason', 'label' => 'Reason'], ['name' => 'created_at', 'label' => 'Added', 'type' => 'date']];
    }

    public function filters(): array
    {
        return [['name' => 'type', 'label' => 'Type', 'options' => self::enum(['email', 'email_domain', 'phone', 'ip', 'word', 'handle'])]];
    }

    public function saving(Model $m, array $data, Request $r): void
    {
        $m->value = mb_strtolower(trim((string) $m->value));
        $m->created_by ??= $r->user('admin')?->id;
    }

    public function saved(Model $m, array $data, Request $r): void
    {
        \Illuminate\Support\Facades\Cache::forget('blacklist');
    }
}
