<?php

namespace App\Admin;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Declarative admin resource: one class = list + filters + search + form + validation + row actions + CSV export.
 * Field types: text textarea html number money percent bool select multiselect date datetime json trans trans_area
 *              image url email color tags relation keyvalue readonly
 */
abstract class Resource
{
    public static string $model;
    public static string $label;
    public static string $singular;
    public static string $icon = 'fa-table';
    public static string $permission;          // module; needs {module}.view (or .edit) to see, {module}.edit to change
    public static ?string $editAbility = null;  // override, e.g. 'finance.act'
    public static string $group = 'Other';
    public static array $searchable = [];
    public static string $sort = 'id';
    public static string $dir = 'desc';
    public static bool $readOnly = false;
    public static bool $canCreate = true;
    public static bool $canDelete = true;
    public static int $perPage = 25;

    abstract public function fields(): array;

    abstract public function columns(): array;

    public function filters(): array
    {
        return [];
    }

    public function with(): array
    {
        return [];
    }

    public function query(Builder $q, Request $r): Builder
    {
        return $q;
    }

    /** [['key'=>'approve','label'=>'Approve','icon'=>'fa-check','tone'=>'success','confirm'=>'Sure?','when'=>fn($m)=>bool]] */
    public function actions(): array
    {
        return [];
    }

    public function runAction(string $key, Model $m, Request $r): ?string
    {
        return null;
    }

    public function bulkActions(): array
    {
        return static::$canDelete && ! static::$readOnly ? [['key' => 'delete', 'label' => 'Delete selected', 'tone' => 'danger', 'confirm' => 'Delete selected rows?']] : [];
    }

    public function saving(Model $m, array $data, Request $r): void {}

    public function saved(Model $m, array $data, Request $r): void {}

    public function defaults(): array
    {
        return [];
    }

    // ----------------------------------------------------------------

    public static function viewAbility(): array
    {
        return [static::$permission.'.view', static::editAbilityName()];
    }

    public static function editAbilityName(): string
    {
        return static::$editAbility ?? static::$permission.'.edit';
    }

    public static function slug(): string
    {
        return Str::kebab(Str::beforeLast(class_basename(static::class), 'Resource'));
    }

    public function newQuery(): Builder
    {
        return (static::$model)::query()->with($this->with());
    }

    public function meta(): array
    {
        return ['slug' => static::slug(), 'label' => static::$label, 'singular' => static::$singular, 'icon' => static::$icon, 'group' => static::$group,
            'readOnly' => static::$readOnly, 'canCreate' => static::$canCreate && ! static::$readOnly, 'canDelete' => static::$canDelete && ! static::$readOnly,
            'searchable' => static::$searchable !== [], 'columns' => array_map(fn ($c) => array_diff_key($c, ['value' => 1]), $this->columns()),
            'filters' => $this->filters(), 'bulk' => $this->bulkActions(), 'fields' => array_map(fn ($f) => array_diff_key($f, ['rules' => 1, 'value' => 1, 'save' => 1]), $this->fields())];
    }

    public function row(Model $m): array
    {
        $out = ['_id' => $m->getKey()];
        foreach ($this->columns() as $c) {
            $v = isset($c['value']) ? ($c['value'])($m) : data_get($m, $c['name']);
            $out[$c['name']] = match ($c['type'] ?? 'text') {
                'date' => $v ? \Illuminate\Support\Carbon::parse($v)->format('d M Y') : null,
                'datetime' => $v ? \Illuminate\Support\Carbon::parse($v)->format('d M Y, H:i') : null,
                'money' => $v === null ? null : rupees((int) $v),
                'image' => $v ? media_url($v) : null,
                'trans' => is_array($v) ? ($v[app()->getLocale()] ?? $v['en'] ?? reset($v)) : $v,
                'bool' => (bool) $v,
                default => is_array($v) ? json_encode($v) : $v,
            };
        }
        $out['_actions'] = collect($this->actions())->filter(fn ($a) => ! isset($a['when']) || ($a['when'])($m))->map(fn ($a) => array_diff_key($a, ['when' => 1]))->values();

        return $out;
    }

    /** Model → form values (paise → rupees etc.). */
    public function values(?Model $m): array
    {
        $out = [];
        foreach ($this->fields() as $f) {
            $n = $f['name'];
            $v = $m ? (isset($f['value']) ? ($f['value'])($m) : $m->getAttribute($n)) : ($this->defaults()[$n] ?? $f['default'] ?? null);
            $out[$n] = match ($f['type']) {
                'money' => $v === null ? null : round(((int) $v) / 100, 2),
                'date' => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d') : null,
                'datetime' => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d\TH:i') : null,
                'trans', 'trans_area', 'trans_html' => is_array($v) ? $v : ['en' => (string) $v],
                'json', 'keyvalue' => is_string($v) ? $v : json_encode($v ?? ($f['type'] === 'keyvalue' ? (object) [] : null), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
                'tags', 'multiselect' => is_array($v) ? $v : array_values(array_filter(array_map('trim', explode(',', (string) $v)))),
                'bool' => (bool) $v,
                default => $v,
            };
        }

        return $out;
    }

    public function rules(?Model $m): array
    {
        $rules = [];
        foreach ($this->fields() as $f) {
            if (($f['type'] ?? '') === 'readonly') {
                continue;
            }
            $r = $f['rules'] ?? 'nullable';
            if (is_string($r) && $m) {
                $r = str_replace('{id}', (string) $m->getKey(), $r);
            }
            $base = $f['name'];
            if (in_array($f['type'], ['trans', 'trans_area', 'trans_html'], true)) {
                $rules[$base] = 'nullable|array';
                foreach (array_keys(config('kuyoto.locales')) as $i => $loc) {
                    $rules["$base.$loc"] = $i === 0 ? $r : 'nullable|string|max:'.($f['type'] === 'trans' ? 500 : 20000);
                }
            } elseif (in_array($f['type'], ['tags', 'multiselect'], true)) {
                $rules[$base] = 'nullable|array';
                $rules["$base.*"] = 'string|max:120';
            } else {
                $rules[$base] = $r;
            }
        }

        return $rules;
    }

    /** Validated input → model attributes. */
    public function fill(Model $m, array $data): void
    {
        foreach ($this->fields() as $f) {
            $n = $f['name'];
            if (! array_key_exists($n, $data) || ($f['type'] ?? '') === 'readonly' || ! empty($f['virtual'])) {
                continue;
            }
            $v = $data[$n];
            if (isset($f['save'])) {
                ($f['save'])($m, $v);

                continue;
            }
            $m->setAttribute($n, match ($f['type']) {
                'money' => $v === null || $v === '' ? null : (int) round(((float) $v) * 100),
                'number' => $v === null || $v === '' ? null : $v + 0,
                'bool' => (bool) $v,
                'json', 'keyvalue' => $v === null || $v === '' ? null : json_decode((string) $v, true),
                'trans', 'trans_area' => array_filter((array) $v, fn ($x) => $x !== null && $x !== ''),
                'trans_html' => array_map(fn ($x) => \App\Domain\Cms\HtmlSanitizer::clean((string) $x), array_filter((array) $v, fn ($x) => $x !== null && $x !== '')),
                'html' => \App\Domain\Cms\HtmlSanitizer::clean((string) $v),
                'tags', 'multiselect' => array_values((array) $v),
                default => $v === '' ? null : $v,
            });
        }
    }

    public static function options(string $model, string $label = 'name', ?callable $scope = null): array
    {
        $q = $model::query();
        if ($scope) {
            $scope($q);
        }

        return $q->limit(500)->get()->map(fn ($m) => ['value' => $m->getKey(), 'label' => is_array($m->$label) ? ($m->$label['en'] ?? reset($m->$label)) : (string) $m->$label])->all();
    }

    public static function enum(array $values): array
    {
        return collect($values)->map(fn ($l, $v) => ['value' => is_int($v) ? $l : $v, 'label' => is_int($v) ? Str::headline($l) : $l])->values()->all();
    }
}
