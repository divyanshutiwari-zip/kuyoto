<?php

namespace App\Admin\Resources;

use App\Admin\Resource;

class LessonResource extends Resource
{
    public static string $model = \App\Models\Lesson::class;
    public static string $label = 'Lessons';
    public static string $singular = 'Lesson';
    public static string $icon = 'fa-graduation-cap';
    public static string $permission = 'help';
    public static string $group = 'Support';
    public static array $searchable = ['slug', 'title'];
    public static string $sort = 'sort';
    public static string $dir = 'asc';

    public function fields(): array
    {
        return [['name' => 'title', 'type' => 'trans', 'label' => 'Title', 'rules' => 'required|string|max:160'],
            ['name' => 'slug', 'type' => 'text', 'label' => 'Slug', 'rules' => 'required|alpha_dash|max:120|unique:lessons,slug,{id}', 'col' => 'third'],
            ['name' => 'audience', 'type' => 'select', 'label' => 'For', 'rules' => 'required|in:creator,brand,all', 'options' => self::enum(['creator' => 'Creators', 'brand' => 'Brands', 'all' => 'Everyone']), 'col' => 'third'],
            ['name' => 'minutes', 'type' => 'number', 'label' => 'Minutes to read', 'rules' => 'required|integer|min:1|max:120', 'default' => 3, 'col' => 'third'],
            ['name' => 'summary', 'type' => 'trans', 'label' => 'One-line summary', 'rules' => 'nullable|string|max:255'],
            ['name' => 'video_url', 'type' => 'url', 'label' => 'Video link (YouTube)', 'rules' => 'nullable|url|max:255'],
            ['name' => 'body', 'type' => 'trans_html', 'label' => 'Lesson', 'rules' => 'nullable|string'],
            ['name' => 'sort', 'type' => 'number', 'label' => 'Order', 'rules' => 'nullable|integer', 'col' => 'third'],
            ['name' => 'is_published', 'type' => 'bool', 'label' => 'Published', 'default' => true]];
    }

    public function columns(): array
    {
        return [['name' => 'title', 'label' => 'Title', 'type' => 'trans'], ['name' => 'audience', 'label' => 'For', 'type' => 'badge'], ['name' => 'minutes', 'label' => 'Min', 'type' => 'number'], ['name' => 'is_published', 'label' => 'Live', 'type' => 'bool']];
    }
}
