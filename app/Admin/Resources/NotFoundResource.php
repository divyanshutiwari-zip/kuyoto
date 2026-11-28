<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class NotFoundResource extends Resource
{
    public static string $model = \App\Models\NotFoundLog::class;
    public static string $label = '404 log';
    public static string $singular = '404';
    public static string $icon = 'fa-circle-exclamation';
    public static string $permission = 'seo';
    public static string $group = 'SEO';
    public static array $searchable = ['path'];
    public static string $sort = 'hits';
    public static bool $canCreate = false;

    public function fields(): array
    {
        return [['name' => 'path', 'type' => 'readonly', 'label' => 'Path'], ['name' => 'last_referer', 'type' => 'readonly', 'label' => 'Last referrer']];
    }

    public function columns(): array
    {
        return [['name' => 'path', 'label' => 'Path', 'type' => 'code'], ['name' => 'hits', 'label' => 'Hits', 'type' => 'number'], ['name' => 'last_referer', 'label' => 'Referrer'], ['name' => 'last_seen_at', 'label' => 'Last seen', 'type' => 'datetime']];
    }

    public function actions(): array
    {
        return [['key' => 'redirect', 'label' => 'Redirect to home', 'icon' => 'fa-route']];
    }

    public function runAction(string $key, Model $m, Request $r): ?string
    {
        \App\Models\Redirect::firstOrCreate(['from_path' => $m->path], ['to_url' => $r->input('to', '/'), 'status_code' => 301]);
        \Illuminate\Support\Facades\Cache::forget('redirects.map');
        $m->delete();

        return 'Redirect created — edit it under Redirects.';
    }
}
