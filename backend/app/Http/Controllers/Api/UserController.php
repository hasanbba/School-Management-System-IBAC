<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = User::with('roles')->latest();
        if ($request->search) {
            $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->search.'%')->orWhere('email', 'like', '%'.$request->search.'%'));
        }
        if ($request->filled('role')) {
            $q->whereHas('roles', fn ($roles) => $roles->where('name', $request->input('role')));
        }

        $perPage = min(100, max(10, (int) $request->input('per_page', 20)));

        return response()->json($q->paginate($perPage));
    }

    public function store(Request $request)
    {
        $v = $request->validate(['name' => 'required|string|max:255', 'email' => 'required|email|max:255|unique:users', 'password' => 'required|string|min:12|max:255', 'roles' => 'nullable|array', 'roles.*' => 'string|exists:roles,name']);
        $this->ensureAssignableRoles($request, $v['roles'] ?? []);
        $u = User::create(['name' => $v['name'], 'email' => $v['email'], 'password' => Hash::make($v['password'])]);
        if (! empty($v['roles'])) {
            $u->syncRoles($v['roles']);
            ActivityLogger::recordSnapshot('updated', 'User', $u->id, $u->name, ['old' => ['roles' => []], 'new' => ['roles' => array_values($v['roles'])]]);
        }

        return response()->json($u->load('roles'), 201);
    }

    public function show($id)
    {
        return response()->json(User::with('roles')->findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $u = User::findOrFail($id);
        $v = $request->validate(['name' => 'sometimes|required|string|max:255', 'email' => 'sometimes|required|email|max:255|unique:users,email,'.$id, 'password' => 'nullable|string|min:12|max:255', 'roles' => 'nullable|array', 'roles.*' => 'string|exists:roles,name', 'is_active' => 'sometimes|boolean']);
        $this->ensureAssignableRoles($request, $v['roles'] ?? []);
        if (array_key_exists('is_active', $v) && ! $v['is_active'] && $u->is_active !== false) {
            abort_if($u->id === $request->user()->id, 422, 'You cannot disable your own account.');
            abort_if($u->hasRole('Admin') && User::role('Admin')->where('is_active', true)->count() <= 1, 422, 'At least one administrator account must remain active.');
        }
        if (array_key_exists('roles', $v) && $u->hasRole('Admin') && $u->is_active !== false && ! in_array('Admin', $v['roles'] ?? [], true) && User::role('Admin')->where('is_active', true)->count() <= 1) {
            abort(422, 'At least one administrator account must remain active.');
        }
        $oldRoles = $u->getRoleNames()->all();
        if (isset($v['name'])) {
            $u->name = $v['name'];
        }
        if (isset($v['email'])) {
            $u->email = $v['email'];
        }
        $passwordChanged = ! empty($v['password']);
        if ($passwordChanged) {
            $u->password = Hash::make($v['password']);
        }
        $wasActive = $u->is_active !== false;
        if (array_key_exists('is_active', $v)) {
            $u->is_active = (bool) $v['is_active'];
        }
        $u->save();
        if ($passwordChanged || ! $u->is_active) {
            $u->tokens()->delete();
        }
        if ($wasActive !== ($u->is_active !== false)) {
            ActivityLogger::recordSnapshot('updated', 'User', $u->id, $u->name, ['old' => ['is_active' => $wasActive], 'new' => ['is_active' => ! $wasActive]]);
        }
        if (array_key_exists('roles', $v)) {
            $u->syncRoles($v['roles'] ?? []);
            $newRoles = $u->getRoleNames()->all();
            if ($oldRoles !== $newRoles) {
                ActivityLogger::recordSnapshot('updated', 'User', $u->id, $u->name, ['old' => ['roles' => $oldRoles], 'new' => ['roles' => $newRoles]]);
            }
        }

        return response()->json($u->load('roles'));
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        if ($user->hasRole('Admin') && $user->is_active !== false && User::role('Admin')->where('is_active', true)->count() <= 1) {
            abort(422, 'At least one administrator account must remain active.');
        }
        $user->delete();

        return response()->json(['ok' => true]);
    }

    public function roles()
    {
        return response()->json(Role::with('permissions')->latest()->get());
    }

    public function storeRole(Request $request)
    {
        $v = $request->validate(['name' => 'required|unique:roles', 'permissions' => 'nullable|array', 'permissions.*' => 'string|exists:permissions,name']);
        $this->ensureAssignablePermissions($request, $v['permissions'] ?? []);
        $r = Role::create(['name' => $v['name'], 'guard_name' => 'web']);
        if (! empty($v['permissions'])) {
            $r->syncPermissions($v['permissions']);
        }
        ActivityLogger::recordSnapshot('created', 'Role', $r->id, $r->name, ['new' => ['name' => $r->name, 'permissions' => $r->permissions->pluck('name')->all()]]);

        return response()->json($r->load('permissions'), 201);
    }

    public function updateRole(Request $request, $id)
    {
        $r = Role::findOrFail($id);
        abort_if($r->name === 'Admin', 422, 'The built-in administrator role cannot be changed.');
        $v = $request->validate(['name' => 'sometimes|unique:roles,name,'.$id, 'permissions' => 'nullable|array', 'permissions.*' => 'string|exists:permissions,name']);
        $this->ensureAssignablePermissions($request, $v['permissions'] ?? []);
        $old = ['name' => $r->name, 'permissions' => $r->permissions()->pluck('name')->all()];
        if (isset($v['name'])) {
            $r->name = $v['name'];
        }
        $r->save();
        if (array_key_exists('permissions', $v)) {
            $r->syncPermissions($v['permissions'] ?? []);
        }
        $new = ['name' => $r->name, 'permissions' => $r->permissions()->pluck('name')->all()];
        if ($old !== $new) {
            ActivityLogger::recordSnapshot('updated', 'Role', $r->id, $r->name, ['old' => $old, 'new' => $new]);
        }

        return response()->json($r->load('permissions'));
    }

    public function destroyRole($id)
    {
        $role = Role::findOrFail($id);
        abort_if($role->name === 'Admin', 422, 'The built-in administrator role cannot be deleted.');
        ActivityLogger::recordSnapshot('deleted', 'Role', $role->id, $role->name, ['old' => ['name' => $role->name, 'permissions' => $role->permissions()->pluck('name')->all()]]);
        $role->delete();

        return response()->json(['ok' => true]);
    }

    public function permissions()
    {
        return response()->json(Permission::all()->pluck('name'));
    }

    private function ensureAssignablePermissions(Request $request, array $permissions): void
    {
        if ($request->user()?->hasRole('Admin')) {
            return;
        }

        foreach ($permissions as $permission) {
            abort_unless($request->user()?->can($permission), 403, 'You cannot grant permissions you do not have.');
        }
    }

    private function ensureAssignableRoles(Request $request, array $roles): void
    {
        if ($request->user()?->hasRole('Admin')) {
            return;
        }

        foreach ($roles as $role) {
            abort_unless($request->user()?->hasRole($role), 403, 'You cannot assign roles you do not have.');
        }
    }
}
