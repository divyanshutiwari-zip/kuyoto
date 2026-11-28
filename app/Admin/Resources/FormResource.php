<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class FormResource extends Resource
{
    public static string $model = \App\Models\Form::class;
    public static string $label = 'Forms';
    public static string $singular = 'Form';
    public static string $icon = 'fa-list-check';
    public static string $permission = 'forms';
    public static string $group = 'Content';

    public function fields(): array
    {
        return [['name' => 'name', 'type' => 'text', 'label' => 'Name', 'rules' => 'required|max:120', 'col' => 'half'],
            ['name' => 'slug', 'type' => 'text', 'label' => 'Slug', 'rules' => 'required|alpha_dash|max:60|unique:forms,slug,{id}', 'col' => 'half', 'help' => 'Pick it in the CMS “Form” section'],
            ['name' => 'fields', 'type' => 'formfields', 'label' => 'Fields', 'rules' => 'required|array|min:1'],
            ['name' => 'notify_email', 'type' => 'email', 'label' => 'Email submissions to', 'rules' => 'nullable|email', 'col' => 'half'],
            ['name' => 'success_message', 'type' => 'trans', 'label' => 'Thank-you message', 'rules' => 'nullable|string|max:300'],
            ['name' => 'is_active', 'type' => 'bool', 'label' => 'Active', 'default' => true]];
    }

    public function columns(): array
    {
        return [['name' => 'name', 'label' => 'Form'], ['name' => 'slug', 'label' => 'Slug', 'type' => 'code'], ['name' => 'submissions_count', 'label' => 'Submissions', 'type' => 'number'], ['name' => 'is_active', 'label' => 'Active', 'type' => 'bool']];
    }

    public function query(Builder $q, Request $r): Builder
    {
        return $q->withCount('submissions');
    }

    public function fill(Model $m, array $data): void
    {
        $fields = $data['fields'] ?? null;
        unset($data['fields']);
        parent::fill($m, $data);
        if (is_array($fields)) {
            $m->fields = collect($fields)->map(fn ($f) => ['name' => \Illuminate\Support\Str::snake((string) ($f['name'] ?? $f['label'] ?? 'field')), 'label' => (string) ($f['label'] ?? ''),
                'type' => in_array($f['type'] ?? 'text', ['text', 'email', 'tel', 'textarea', 'select', 'checkbox', 'number'], true) ? $f['type'] : 'text',
                'required' => (bool) ($f['required'] ?? false), 'options' => array_values(array_filter(array_map('trim', explode(',', (string) ($f['options'] ?? '')))))])->values()->all();
        }
    }

    public function values(?Model $m): array
    {
        $v = parent::values($m);
        $v['fields'] = collect($m?->fields ?? [['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true], ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true]])
            ->map(fn ($f) => [...$f, 'options' => implode(', ', $f['options'] ?? [])])->all();

        return $v;
    }

    public function rules(?Model $m): array
    {
        return [...parent::rules($m), 'fields.*.label' => 'required|string|max:80', 'fields.*.type' => 'required|string', 'fields.*.required' => 'boolean', 'fields.*.options' => 'nullable|string|max:500', 'fields.*.name' => 'nullable|string|max:40'];
    }
}
