<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class RedirectResource extends Resource
{
    public static string $model = \App\Models\Redirect::class;
    public static string $label = 'Redirects';
    public static string $singular = 'Redirect';
    public static string $icon = 'fa-route';
    public static string $permission = 'seo';
    public static string $group = 'SEO';
    public static array $searchable = ['from_path', 'to_url'];

    public function fields(): array
    {
        return [['name' => 'from_path', 'type' => 'text', 'label' => 'From path', 'rules' => 'required|starts_with:/|max:255|unique:redirects,from_path,{id}', 'help' => 'e.g. /old-page', 'col' => 'half'],
            ['name' => 'to_url', 'type' => 'text', 'label' => 'To (path or full URL)', 'rules' => 'required|max:255', 'col' => 'half'],
            ['name' => 'status_code', 'type' => 'select', 'label' => 'Type', 'rules' => 'required|in:301,302,307,410', 'options' => self::enum(['301' => '301 Permanent', '302' => '302 Temporary', '307' => '307 Temporary (keep method)', '410' => '410 Gone']), 'default' => '301', 'col' => 'half'],
            ['name' => 'is_active', 'type' => 'bool', 'label' => 'Active', 'default' => true, 'col' => 'half']];
    }

    public function columns(): array
    {
        return [['name' => 'from_path', 'label' => 'From', 'type' => 'code'], ['name' => 'to_url', 'label' => 'To'], ['name' => 'status_code', 'label' => 'Code', 'type' => 'badge'],
            ['name' => 'hits', 'label' => 'Hits', 'type' => 'number'], ['name' => 'is_active', 'label' => 'Active', 'type' => 'bool']];
    }

    public function saved(Model $m, array $data, Request $r): void
    {
        \Illuminate\Support\Facades\Cache::forget('redirects.map');
    }
}
