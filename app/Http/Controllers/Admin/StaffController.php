<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Staff accounts + roles with a permission matrix (module.action). Superadmin always bypasses. */
class StaffController extends Controller
{
    public function __construct(private readonly Audit $audit) {}

    private function syncPermissions(): void
    {
        foreach (config('permissions') as $perms) {
            foreach (array_keys($perms) as $p) {
                Permission::findOrCreate($p, 'admin');
            }
        }
    }

    public function index()
    {
        $this->syncPermissions();

        return Inertia::render('Admin/Staff', [
            'staff' => Admin::with('roles:id,name')->orderByDesc('is_super')->orderBy('name')->get()->map(fn ($a) => [...$a->only('id', 'name', 'email', 'is_super', 'status'),
                'roles' => $a->roles->pluck('name'), 'extra' => $a->is_super ? [] : $a->getDirectPermissions()->pluck('name'), 'twofa' => (bool) $a->two_factor_confirmed_at, 'last_login' => $a->last_login_at?->diffForHumans()]),
            'roles' => Role::where('guard_name', 'admin')->with('permissions:id,name')->get()->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'permissions' => $r->permissions->pluck('name')]),
            'catalog' => config('permissions'),
            'presets' => collect(config('role_presets'))->map(fn ($p, $k) => ['key' => $k, 'name' => $p['name'], 'icon' => $p['icon'], 'about' => $p['about'], 'count' => count($p['permissions']),
                'exists' => Role::where('guard_name', 'admin')->where('name', $p['name'])->exists()])->values(),
        ]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:80', 'email' => 'required|email|max:190|unique:admins,email', 'password' => ['required', Password::min(12)->mixedCase()->numbers()->symbols()],
            'roles' => 'nullable|array', 'roles.*' => 'exists:roles,name', 'extra' => 'nullable|array', 'extra.*' => 'string']);
        $this->syncPermissions();
        $a = Admin::create(['name' => $d['name'], 'email' => strtolower($d['email']), 'password' => $d['password'], 'is_super' => false, 'status' => 'active']);
        $a->syncRoles($d['roles'] ?? []);
        $a->syncPermissions($this->clean($d['extra'] ?? []));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->audit->log('staff.created', $a, null, ['roles' => $d['roles'] ?? [], 'extra' => $d['extra'] ?? []]);

        return $this->ok('Staff account created. They must set up 2FA on first login.');
    }

    public function update(Request $r, Admin $admin)
    {
        abort_if($admin->is_super && ! $r->user('admin')->is($admin) && Admin::where('is_super', true)->count() <= 1, 422, 'Keep at least one superadmin.');
        $d = $r->validate(['name' => 'required|string|max:80', 'email' => ['required', 'email', Rule::unique('admins', 'email')->ignore($admin->id)], 'status' => 'required|in:active,disabled',
            'roles' => 'nullable|array', 'roles.*' => 'exists:roles,name', 'extra' => 'nullable|array', 'extra.*' => 'string', 'password' => ['nullable', Password::min(12)->mixedCase()->numbers()->symbols()]]);
        abort_if($admin->is($r->user('admin')) && $d['status'] !== 'active', 422, 'You cannot disable yourself.');
        $admin->fill(['name' => $d['name'], 'email' => strtolower($d['email']), 'status' => $d['status']]);
        if (! empty($d['password'])) {
            $admin->password = $d['password'];
        }
        $admin->save();
        if (! $admin->is_super) {
            $this->syncPermissions();
            $admin->syncRoles($d['roles'] ?? []);
            $admin->syncPermissions($this->clean($d['extra'] ?? []));
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
        $this->audit->log('staff.updated', $admin, null, ['roles' => $d['roles'] ?? [], 'extra' => $d['extra'] ?? []]);

        return $this->ok('Saved.');
    }

    public function reset2fa(Request $r, Admin $admin)
    {
        abort_if($admin->is($r->user('admin')), 422, 'Reset your own 2FA from a second superadmin account.');
        $admin->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        $this->audit->log('staff.2fa_reset', $admin);

        return $this->ok('2FA reset — they will enrol again at next login.');
    }

    public function storeRole(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:60|unique:roles,name', 'permissions' => 'nullable|array', 'permissions.*' => 'string']);
        $this->syncPermissions();
        $role = Role::create(['name' => $d['name'], 'guard_name' => 'admin']);
        $role->syncPermissions($this->clean($d['permissions'] ?? []));
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $this->ok('Role created.');
    }

    public function updateRole(Request $r, Role $role)
    {
        $d = $r->validate(['name' => ['required', 'string', 'max:60', Rule::unique('roles', 'name')->ignore($role->id)], 'permissions' => 'nullable|array', 'permissions.*' => 'string']);
        $this->syncPermissions();
        $role->update(['name' => $d['name']]);
        $role->syncPermissions($this->clean($d['permissions'] ?? []));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->audit->log('role.updated', null, null, ['role' => $role->name, 'permissions' => $d['permissions'] ?? []]);

        return $this->ok('Role saved.');
    }

    /** Create (or refresh) a ready-made role such as HR, Sales, Developer or SEO from config/role_presets.php. */
    public function presetRole(Request $r)
    {
        $key = (string) $r->validate(['key' => 'required|string|in:'.implode(',', array_keys(config('role_presets')))])['key'];
        $p = config('role_presets.'.$key);
        $this->syncPermissions();
        $role = Role::findOrCreate($p['name'], 'admin');
        $role->syncPermissions($this->clean($p['permissions']));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->audit->log('role.preset', null, null, ['role' => $p['name']]);

        return $this->ok("Role “{$p['name']}” is ready — assign it to a staff member, or edit it to fine-tune.");
    }

    public function destroyRole(Role $role)
    {
        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $this->ok('Role deleted.');
    }

    private function clean(array $perms): array
    {
        $all = collect(config('permissions'))->flatMap(fn ($g) => array_keys($g))->all();

        return array_values(array_intersect($perms, $all));
    }
}
