<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    private const PROTECTED_ROLES = ['super-admin', 'admin', 'manager', 'agent', 'customer'];

    public function index(): View
    {
        $roles = Role::withCount(['users', 'permissions'])->orderBy('name')->get();

        return view('admin.roles.index', [
            'roles' => $roles,
            'permissionCount' => Permission::count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_-]+$/', 'unique:roles,name'],
        ]);

        $role = Role::create(['name' => $validated['name'], 'guard_name' => 'web']);
        ActivityLogService::logCustom($request->user()->id, 'role_create', Role::class, $role->id, $role->name);

        return redirect()->route('admin.roles.edit', $role)->with('success', 'Role created. Assign permissions below.');
    }

    public function edit(Role $role): View
    {
        $role->load('permissions');

        $permissions = Permission::orderBy('name')->get()->groupBy(
            fn (Permission $permission) => str_contains($permission->name, '.')
                ? explode('.', $permission->name)[0]
                : 'general'
        );

        return view('admin.roles.edit', [
            'role' => $role,
            'permissions' => $permissions,
            'rolePermissions' => $role->permissions->pluck('name')->all(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        ActivityLogService::logCustom($request->user()->id, 'role_update', Role::class, $role->id, $role->name);

        return back()->with('success', 'Permissions updated for '.$role->name.'.');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        if (in_array($role->name, self::PROTECTED_ROLES, true)) {
            return back()->with('error', 'Core roles cannot be deleted.');
        }

        $id = $role->id;
        $name = $role->name;
        $role->delete();
        ActivityLogService::logCustom($request->user()->id, 'role_delete', Role::class, $id, $name);

        return redirect()->route('admin.roles.index')->with('success', 'Role deleted.');
    }
}
