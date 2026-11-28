<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuthorResource extends Resource
{
    public static string $model = \App\Models\Author::class;
    public static string $label = 'Authors';
    public static string $singular = 'Author';
    public static string $icon = 'fa-pen-nib';
    public static string $permission = 'blog';
    public static string $group = 'Content';

    public function fields(): array
    {
        return [['name' => 'name', 'type' => 'text', 'label' => 'Name', 'rules' => 'required|max:80', 'col' => 'half'],
            ['name' => 'slug', 'type' => 'text', 'label' => 'Slug', 'rules' => 'required|alpha_dash|max:80|unique:authors,slug,{id}', 'col' => 'half'],
            ['name' => 'avatar_path', 'type' => 'image', 'label' => 'Photo', 'rules' => 'nullable|string|max:255'],
            ['name' => 'bio', 'type' => 'textarea', 'label' => 'Bio (E-E-A-T)', 'rules' => 'nullable|max:1000']];
    }

    public function columns(): array
    {
        return [['name' => 'avatar_path', 'label' => '', 'type' => 'image'], ['name' => 'name', 'label' => 'Name'], ['name' => 'slug', 'label' => 'Slug']];
    }
}
