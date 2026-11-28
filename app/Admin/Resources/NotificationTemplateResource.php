<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class NotificationTemplateResource extends Resource
{
    public static string $model = \App\Models\NotificationTemplate::class;
    public static string $label = 'Notification templates';
    public static string $singular = 'Template';
    public static string $icon = 'fa-envelope-open-text';
    public static string $permission = 'templates';
    public static string $group = 'Support';
    public static array $searchable = ['key', 'subject', 'body'];
    public static string $sort = 'key';
    public static string $dir = 'asc';

    public function fields(): array
    {
        return [['name' => 'key', 'type' => 'text', 'label' => 'Event key', 'rules' => 'required|max:60', 'col' => 'third', 'help' => 'e.g. booking.requested'],
            ['name' => 'channel', 'type' => 'select', 'label' => 'Channel', 'rules' => 'required|in:email,push,whatsapp,sms', 'options' => self::enum(['email' => 'Email', 'push' => 'In-app + web push', 'whatsapp' => 'WhatsApp', 'sms' => 'SMS']), 'col' => 'third'],
            ['name' => 'locale', 'type' => 'select', 'label' => 'Language', 'rules' => 'required|in:en,hi', 'options' => self::enum(config('kuyoto.locales')), 'col' => 'third'],
            ['name' => 'subject', 'type' => 'text', 'label' => 'Subject / title', 'rules' => 'nullable|max:200'],
            ['name' => 'body', 'type' => 'textarea', 'label' => 'Body', 'rules' => 'required|max:5000', 'help' => 'Use {name}, {booking}, {amount}, {link} … Markdown allowed for email.', 'rows' => 8],
            ['name' => 'is_active', 'type' => 'bool', 'label' => 'Active', 'default' => true]];
    }

    public function columns(): array
    {
        return [['name' => 'key', 'label' => 'Event', 'type' => 'code'], ['name' => 'channel', 'label' => 'Channel', 'type' => 'badge'], ['name' => 'locale', 'label' => 'Lang'],
            ['name' => 'subject', 'label' => 'Subject'], ['name' => 'is_active', 'label' => 'On', 'type' => 'bool']];
    }

    public function filters(): array
    {
        return [['name' => 'channel', 'label' => 'Channel', 'options' => self::enum(['email', 'push', 'whatsapp', 'sms'])], ['name' => 'locale', 'label' => 'Language', 'options' => self::enum(config('kuyoto.locales'))]];
    }
}
