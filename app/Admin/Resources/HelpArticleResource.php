<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class HelpArticleResource extends Resource
{
    public static string $model = \App\Models\HelpArticle::class;
    public static string $label = 'Help centre';
    public static string $singular = 'Help article';
    public static string $icon = 'fa-life-ring';
    public static string $permission = 'help';
    public static string $group = 'Support';
    public static array $searchable = ['slug', 'title'];
    public static string $sort = 'sort';
    public static string $dir = 'asc';

    public function fields(): array
    {
        return [['name' => 'title', 'type' => 'trans', 'label' => 'Title', 'rules' => 'required|string|max:200'],
            ['name' => 'slug', 'type' => 'text', 'label' => 'Slug', 'rules' => 'required|alpha_dash|max:120|unique:help_articles,slug,{id}', 'col' => 'third'],
            ['name' => 'category', 'type' => 'select', 'label' => 'Category', 'rules' => 'required|max:40', 'options' => self::enum(['getting-started' => 'Getting started', 'brands' => 'For brands', 'creators' => 'For creators', 'payments' => 'Payments & payouts', 'safety' => 'Trust & safety', 'account' => 'Account']), 'col' => 'third'],
            ['name' => 'sort', 'type' => 'number', 'label' => 'Order', 'rules' => 'nullable|integer', 'col' => 'third'],
            ['name' => 'body', 'type' => 'trans_html', 'label' => 'Article', 'rules' => 'required|string'],
            ['name' => 'is_published', 'type' => 'bool', 'label' => 'Published', 'default' => true]];
    }

    public function columns(): array
    {
        return [['name' => 'title', 'label' => 'Title', 'type' => 'trans'], ['name' => 'category', 'label' => 'Category', 'type' => 'badge'], ['name' => 'views', 'label' => 'Views', 'type' => 'number'], ['name' => 'is_published', 'label' => 'Live', 'type' => 'bool']];
    }
}
