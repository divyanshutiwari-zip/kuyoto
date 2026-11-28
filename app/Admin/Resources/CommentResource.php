<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class CommentResource extends Resource
{
    public static string $model = \App\Models\Comment::class;
    public static string $label = 'Blog comments';
    public static string $singular = 'Comment';
    public static string $icon = 'fa-comments';
    public static string $permission = 'blog';
    public static string $group = 'Content';
    public static array $searchable = ['name', 'email', 'body'];
    public static bool $canCreate = false;

    public function fields(): array
    {
        return [['name' => 'name', 'type' => 'text', 'label' => 'Name', 'rules' => 'required|max:80', 'col' => 'half'],
            ['name' => 'email', 'type' => 'email', 'label' => 'Email', 'rules' => 'required|email', 'col' => 'half'],
            ['name' => 'body', 'type' => 'textarea', 'label' => 'Comment', 'rules' => 'required|max:3000'],
            ['name' => 'status', 'type' => 'select', 'label' => 'Status', 'rules' => 'required|in:pending,approved,spam', 'options' => self::enum(['pending', 'approved', 'spam'])]];
    }

    public function columns(): array
    {
        return [['name' => 'name', 'label' => 'By'], ['name' => 'post', 'label' => 'Post', 'value' => fn ($m) => $m->blogPost?->t('title')],
            ['name' => 'body', 'label' => 'Comment', 'type' => 'excerpt'], ['name' => 'status', 'label' => 'Status', 'type' => 'badge'], ['name' => 'created_at', 'label' => 'When', 'type' => 'datetime']];
    }

    public function with(): array
    {
        return ['blogPost:id,title,slug'];
    }

    public function filters(): array
    {
        return [['name' => 'status', 'label' => 'Status', 'options' => self::enum(['pending', 'approved', 'spam'])]];
    }

    public function actions(): array
    {
        return [['key' => 'approve', 'label' => 'Approve', 'icon' => 'fa-check', 'tone' => 'success', 'when' => fn ($m) => $m->status !== 'approved'],
            ['key' => 'spam', 'label' => 'Spam', 'icon' => 'fa-ban', 'tone' => 'danger', 'when' => fn ($m) => $m->status !== 'spam']];
    }

    public function runAction(string $key, Model $m, Request $r): ?string
    {
        $m->update(['status' => $key === 'approve' ? 'approved' : 'spam']);

        return 'Comment updated.';
    }

    public function bulkActions(): array
    {
        return [['key' => 'approve', 'label' => 'Approve selected', 'tone' => 'success'], ['key' => 'spam', 'label' => 'Mark spam', 'tone' => 'danger'], ...parent::bulkActions()];
    }
}
