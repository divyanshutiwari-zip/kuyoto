<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class WebhookResource extends Resource
{
    public static string $model = \App\Models\Webhook::class;
    public static string $label = 'Outgoing webhooks';
    public static string $singular = 'Webhook';
    public static string $icon = 'fa-satellite-dish';
    public static string $permission = 'system';
    public static string $group = 'System';

    public function fields(): array
    {
        return [['name' => 'url', 'type' => 'url', 'label' => 'Endpoint URL (https)', 'rules' => 'required|url|starts_with:https://|max:255'],
            ['name' => 'events', 'type' => 'multiselect', 'label' => 'Events', 'rules' => 'required|array|min:1', 'options' => self::enum(['booking.created', 'booking.paid', 'booking.completed', 'creator.registered', 'brand.registered', 'payout.paid', 'waitlist.joined'])],
            ['name' => 'secret', 'type' => 'text', 'label' => 'Signing secret', 'rules' => 'required|min:16|max:120', 'help' => 'Sent as HMAC-SHA256 in X-Kuyoto-Signature', 'value' => fn () => ''],
            ['name' => 'is_active', 'type' => 'bool', 'label' => 'Active', 'default' => true]];
    }

    public function rules(?Model $m): array
    {
        $r = parent::rules($m);
        if ($m) {
            $r['secret'] = 'nullable|min:16|max:120';
        }

        return $r;
    }

    public function fill(Model $m, array $data): void
    {
        if (($data['secret'] ?? '') === '') {
            unset($data['secret']);
        }
        parent::fill($m, $data);
    }

    public function columns(): array
    {
        return [['name' => 'url', 'label' => 'URL'], ['name' => 'events', 'label' => 'Events', 'value' => fn ($m) => implode(', ', (array) $m->events)], ['name' => 'is_active', 'label' => 'Active', 'type' => 'bool']];
    }
}
