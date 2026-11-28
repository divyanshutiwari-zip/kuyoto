<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Category;

class CategoryResource extends Resource
{
    public static string $model = Category::class;
    public static string $label = 'Categories';
    public static string $singular = 'Category';
    public static string $icon = 'fa-shapes';
    public static string $permission = 'catalog';
    public static string $group = 'Marketplace';
    public static array $searchable = ['name', 'name_hi', 'slug'];
    public static string $sort = 'sort';
    public static string $dir = 'asc';

    public function fields(): array
    {
        return [
            ['name' => 'name', 'type' => 'text', 'label' => 'Name (English)', 'rules' => 'required|max:80', 'col' => 'half'],
            ['name' => 'name_hi', 'type' => 'text', 'label' => 'Name (Hindi)', 'rules' => 'nullable|max:80', 'col' => 'half'],
            ['name' => 'slug', 'type' => 'text', 'label' => 'Slug', 'rules' => 'required|alpha_dash|max:80|unique:categories,slug,{id}', 'col' => 'third'],
            ['name' => 'parent_id', 'type' => 'select', 'label' => 'Parent', 'rules' => 'nullable|exists:categories,id', 'options' => self::options(Category::class, 'name', fn ($q) => $q->whereNull('parent_id')), 'col' => 'third'],
            ['name' => 'sort', 'type' => 'number', 'label' => 'Order', 'rules' => 'nullable|integer|min:0', 'col' => 'third'],
            ['name' => 'icon', 'type' => 'icon', 'label' => 'Icon (Font Awesome)', 'rules' => 'nullable|max:60', 'col' => 'third', 'help' => 'e.g. fa-utensils'],
            ['name' => 'accent', 'type' => 'color', 'label' => 'Accent colour', 'rules' => 'nullable|max:20', 'col' => 'third'],
            ['name' => 'image_path', 'type' => 'image', 'label' => 'Tile image', 'rules' => 'nullable|string|max:255', 'col' => 'third'],
            ['name' => 'is_active', 'type' => 'bool', 'label' => 'Active', 'default' => true, 'col' => 'half'],
            ['name' => 'is_featured', 'type' => 'bool', 'label' => 'Show in “Explore categories”', 'col' => 'half'],
        ];
    }

    public function columns(): array
    {
        return [['name' => 'image_path', 'label' => '', 'type' => 'image'], ['name' => 'name', 'label' => 'Name'], ['name' => 'slug', 'label' => 'Slug'],
            ['name' => 'creators_count', 'label' => 'Creators', 'type' => 'number'], ['name' => 'sort', 'label' => 'Order'],
            ['name' => 'is_active', 'label' => 'Active', 'type' => 'bool'], ['name' => 'is_featured', 'label' => 'Featured', 'type' => 'bool']];
    }
}
