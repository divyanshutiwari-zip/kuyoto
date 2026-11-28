<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class FormSubmissionResource extends Resource
{
    public static string $model = \App\Models\FormSubmission::class;
    public static string $label = 'Form submissions';
    public static string $singular = 'Submission';
    public static string $icon = 'fa-inbox';
    public static string $permission = 'forms';
    public static string $group = 'Content';
    public static bool $canCreate = false;
    public static bool $readOnly = true;

    public function fields(): array
    {
        return [['name' => 'data', 'type' => 'readonly', 'label' => 'Data', 'value' => fn ($m) => json_encode($m->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)]];
    }

    public function columns(): array
    {
        return [['name' => 'form', 'label' => 'Form', 'value' => fn ($m) => $m->form?->name], ['name' => 'summary', 'label' => 'Submission', 'type' => 'excerpt', 'value' => fn ($m) => collect($m->data)->map(fn ($v, $k) => "$k: ".(is_array($v) ? implode(', ', $v) : $v))->implode(' · ')],
            ['name' => 'created_at', 'label' => 'When', 'type' => 'datetime'], ['name' => 'read_at', 'label' => 'Read', 'type' => 'bool']];
    }

    public function with(): array
    {
        return ['form:id,name'];
    }

    public function filters(): array
    {
        return [['name' => 'form_id', 'label' => 'Form', 'options' => self::options(\App\Models\Form::class)]];
    }

    public function actions(): array
    {
        return [['key' => 'read', 'label' => 'Mark read', 'icon' => 'fa-envelope-open', 'when' => fn ($m) => ! $m->read_at]];
    }

    public function runAction(string $key, Model $m, Request $r): ?string
    {
        $m->update(['read_at' => now()]);

        return 'Marked read.';
    }

    public function bulkActions(): array
    {
        return [['key' => 'delete', 'label' => 'Delete selected', 'tone' => 'danger', 'confirm' => 'Delete?']];
    }
}
