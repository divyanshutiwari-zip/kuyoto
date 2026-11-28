<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class BlogTagResource extends Resource
{
    public static string $model = \App\Models\BlogTag::class;
    public static string $label = 'Blog tags';
    public static string $singular = 'Tag';
    public static string $icon = 'fa-tag';
    public static string $permission = 'blog';
    public static string $group = 'Content';
    public static array $searchable = ['name', 'slug'];

    public function fields(): array
    {
        return [['name' => 'name', 'type' => 'text', 'label' => 'Name', 'rules' => 'required|max:60', 'col' => 'half'],
            ['name' => 'slug', 'type' => 'text', 'label' => 'Slug', 'rules' => 'required|alpha_dash|max:60|unique:blog_tags,slug,{id}', 'col' => 'half']];
    }

    public function columns(): array
    {
        return [['name' => 'name', 'label' => 'Name'], ['name' => 'slug', 'label' => 'Slug']];
    }
}
