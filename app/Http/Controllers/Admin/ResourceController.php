<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Registry;
use App\Admin\Resource;
use App\Domain\Audit\Audit;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class ResourceController extends Controller
{
    public function __construct(private readonly Audit $audit) {}

    private function resource(string $slug, Request $r, bool $edit = false): Resource
    {
        $res = Registry::find($slug) ?? abort(404);
        $admin = $r->user('admin');
        $ok = $edit ? $admin->allows($res::editAbilityName()) : collect($res::viewAbility())->contains(fn ($a) => $admin->allows($a));
        abort_unless($ok, 403);

        return $res;
    }

    private function listQuery(Resource $res, Request $r)
    {
        $model = new ($res::$model);
        $table = $model->getTable();
        $q = $res->query($res->newQuery(), $r);
        if (($s = trim((string) $r->query('q'))) !== '' && $res::$searchable) {
            $q->where(function ($w) use ($res, $s) {
                foreach ($res::$searchable as $col) {
                    $w->orWhere($col, 'like', '%'.addcslashes($s, '%_').'%');
                }
            });
        }
        foreach ($res->filters() as $f) {
            $v = $r->query('f_'.$f['name']);
            if ($v !== null && $v !== '' && Schema::hasColumn($table, $f['name'])) {
                $q->where($f['name'], $v);
            }
        }
        $sort = (string) $r->query('sort', $res::$sort);
        $dir = $r->query('dir', $res::$dir) === 'asc' ? 'asc' : 'desc';
        if (! Schema::hasColumn($table, $sort)) {
            $sort = $res::$sort;
        }

        return $q->orderBy($sort, $dir)->orderByDesc($model->getKeyName());
    }

    public function index(Request $r, string $resource)
    {
        $res = $this->resource($resource, $r);
        $page = $this->listQuery($res, $r)->paginate($res::$perPage)->withQueryString();
        $canEdit = $r->user('admin')->allows($res::editAbilityName());

        return Inertia::render('Admin/Resource/Index', [
            'meta' => $res->meta(), 'canEdit' => $canEdit,
            'rows' => collect($page->items())->map(fn ($m) => $res->row($m)),
            'pagination' => ['current' => $page->currentPage(), 'last' => $page->lastPage(), 'total' => $page->total(), 'from' => $page->firstItem(), 'to' => $page->lastItem()],
            'query' => $r->only(['q', 'sort', 'dir']) + collect($r->query())->filter(fn ($v, $k) => str_starts_with($k, 'f_'))->all(),
        ]);
    }

    public function export(Request $r, string $resource)
    {
        $res = $this->resource($resource, $r);
        $this->audit->log('admin.export', null, null, ['resource' => $resource]);
        $cols = array_values(array_filter($res->columns(), fn ($c) => ($c['type'] ?? '') !== 'image'));

        return response()->streamDownload(function () use ($res, $r, $cols) {
            $out = fopen('php://output', 'w');
            fputcsv($out, array_map(fn ($c) => $c['label'] ?: $c['name'], $cols));
            $this->listQuery($res, $r)->chunk(500, function ($rows) use ($out, $res, $cols) {
                foreach ($rows as $m) {
                    $row = $res->row($m);
                    // Neutralise spreadsheet formula injection.
                    fputcsv($out, array_map(fn ($c) => preg_replace('/^([=+\-@])/', "'$1", (string) (is_bool($row[$c['name']] ?? null) ? ($row[$c['name']] ? 'yes' : 'no') : ($row[$c['name']] ?? ''))), $cols));
                }
            });
            fclose($out);
        }, $resource.'-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function create(Request $r, string $resource)
    {
        $res = $this->resource($resource, $r, true);
        abort_if($res::$readOnly || ! $res::$canCreate, 404);

        return Inertia::render('Admin/Resource/Form', ['meta' => $res->meta(), 'values' => $res->values(null), 'id' => null, 'canEdit' => true, 'actions' => []]);
    }

    public function edit(Request $r, string $resource, string $id)
    {
        $res = $this->resource($resource, $r);
        $m = $res->newQuery()->findOrFail($id);

        return Inertia::render('Admin/Resource/Form', ['meta' => $res->meta(), 'values' => $res->values($m), 'id' => $m->getKey(),
            'canEdit' => ! $res::$readOnly && $r->user('admin')->allows($res::editAbilityName()), 'actions' => $res->row($m)['_actions']]);
    }

    public function store(Request $r, string $resource)
    {
        $res = $this->resource($resource, $r, true);
        abort_if($res::$readOnly || ! $res::$canCreate, 404);
        $data = $r->validate($res->rules(null));
        $m = new ($res::$model);
        DB::transaction(function () use ($res, $m, $data, $r) {
            $res->fill($m, $data);
            $res->saving($m, $data, $r);
            $m->save();
            $res->saved($m, $data, $r);
        });
        $this->audit->log('admin.'.$resource.'.created', $m, null, $m->getAttributes());

        return redirect()->route('admin.r.index', $resource)->with('success', $res::$singular.' created.');
    }

    public function update(Request $r, string $resource, string $id)
    {
        $res = $this->resource($resource, $r, true);
        abort_if($res::$readOnly, 404);
        $m = $res->newQuery()->findOrFail($id);
        $data = $r->validate($res->rules($m));
        $before = $m->getAttributes();
        DB::transaction(function () use ($res, $m, $data, $r) {
            $res->fill($m, $data);
            $res->saving($m, $data, $r);
            $m->save();
            $res->saved($m, $data, $r);
        });
        $this->audit->log('admin.'.$resource.'.updated', $m, array_intersect_key($before, $m->getChanges()), $m->getChanges());

        return back()->with('success', 'Saved.');
    }

    public function destroy(Request $r, string $resource, string $id)
    {
        $res = $this->resource($resource, $r, true);
        abort_unless($res::$canDelete && ! $res::$readOnly, 404);
        $m = $res->newQuery()->findOrFail($id);
        $this->audit->log('admin.'.$resource.'.deleted', $m, $m->getAttributes(), null);
        $m->delete();

        return redirect()->route('admin.r.index', $resource)->with('success', 'Deleted.');
    }

    public function action(Request $r, string $resource, string $id, string $action)
    {
        $res = $this->resource($resource, $r, true);
        $m = $res->newQuery()->findOrFail($id);
        $def = collect($res->actions())->firstWhere('key', $action) ?? abort(404);
        abort_if(isset($def['when']) && ! ($def['when'])($m), 422, 'Action not available.');
        $msg = DB::transaction(fn () => $res->runAction($action, $m, $r));
        $this->audit->log('admin.'.$resource.'.'.$action, $m);

        return back()->with('success', $msg ?? 'Done.');
    }

    public function bulk(Request $r, string $resource)
    {
        $res = $this->resource($resource, $r, true);
        $data = $r->validate(['ids' => 'required|array|max:500', 'ids.*' => 'integer', 'action' => 'required|string']);
        abort_unless(collect($res->bulkActions())->contains('key', $data['action']), 404);
        $n = 0;
        DB::transaction(function () use ($res, $data, $r, &$n) {
            foreach ($res->newQuery()->whereKey($data['ids'])->get() as $m) {
                $data['action'] === 'delete' ? $m->delete() : $res->runAction($data['action'], $m, $r);
                $n++;
            }
        });
        $this->audit->log('admin.'.$resource.'.bulk.'.$data['action'], null, null, ['ids' => $data['ids']]);

        return back()->with('success', "$n row(s) updated.");
    }
}
