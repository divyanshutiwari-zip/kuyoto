<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class BlogCategoryResource extends Resource
{
    public static string $model = \App\Models\BlogCategory::class;
    public static string $label = 'Blog categories';
    public static string $singular = 'Blog category';
    public static string $icon = 'fa-folder';
    public static string $permission = 'blog';
    public static string $group = 'Content';
    public static string $sort = 'sort';
    public static string $dir = 'asc';

    public function fields(): array
    {
        return [['name' => 'name', 'type' => 'trans', 'label' => 'Name', 'rules' => 'required|string|max:80'],
            ['name' => 'slug', 'type' => 'text', 'label' => 'Slug', 'rules' => 'required|alpha_dash|max:80|unique:blog_categories,slug,{id}', 'col' => 'half'],
            ['name' => 'sort', 'type' => 'number', 'label' => 'Order', 'rules' => 'nullable|integer', 'col' => 'half']];
    }

    public function columns(): array
    {
        return [['name' => 'name', 'label' => 'Name', 'type' => 'trans'], ['name' => 'slug', 'label' => 'Slug'], ['name' => 'sort', 'label' => 'Order']];
    }
}
