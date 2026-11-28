<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Settings\Integrations;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Superadmin → Integrations: every API key in one place, with a "Test" button. */
class IntegrationController extends Controller
{
    public function index()
    {
        $items = collect(Integrations::all())->map(fn ($i, $id) => [
            'id' => $id, 'name' => $i['name'], 'icon' => $i['icon'], 'brand' => $i['brand'] ?? false, 'cat' => $i['cat'],
            'help' => str_replace('{app}', url('/'), $i['help']), 'status' => Integrations::status($id), 'testable' => isset($i['test']),
            'fields' => array_map(fn ($f) => ['key' => $f[0], 'label' => $f[1], 'type' => $f[2], 'options' => is_array($f[4] ?? null) ? $f[4] : null, 'hint' => is_string($f[4] ?? null) ? $f[4] : null,
                'value' => $f[2] === 'secret' ? '' : (setting($f[0]) ?? ($f[2] === 'bool' ? false : '')), 'saved' => $f[2] === 'secret' ? setting($f[0]) !== null && setting($f[0]) !== '' : null], $i['fields']),
        ])->values();

        return Inertia::render('Admin/Integrations', ['items' => $items]);
    }

    public function update(Request $r, string $id, Audit $audit)
    {
        abort_unless(isset(Integrations::all()[$id]), 404);
        $keys = array_column(Integrations::all()[$id]['fields'], 0);
        $data = [];
        foreach ($keys as $k) {
            $in = str_replace('.', '__', $k);
            if ($r->has($in)) {
                $v = $r->input($in);
                $data[$k] = is_string($v) ? mb_substr(trim($v), 0, 4000) : $v;
            }
        }
        Integrations::save($id, $data);
        $audit->log('admin.integrations.'.$id, null, null, ['fields' => array_keys(array_filter($data, fn ($v) => $v !== '' && $v !== null))]); // never log values

        return back()->with('success', Integrations::all()[$id]['name'].' saved.');
    }

    public function test(Request $r, string $id)
    {
        abort_unless(isset(Integrations::all()[$id]), 404);
        [$ok, $msg] = Integrations::test($id, ['to' => $r->input('to')]);

        return response()->json(['ok' => $ok, 'message' => $msg]);
    }
}
