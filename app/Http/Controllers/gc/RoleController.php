<?php

namespace App\Http\Controllers\GC;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index()
    {
        $pageTitle = 'Roles & Matrix Access';
        $description = 'Manage custom roles and assign access rights across staff members.';

        $roles = Role::with('permissions')->get();

        $permissions = Permission::all()->groupBy(function ($perm) {
            $parts = explode('.', $perm->name);
            return count($parts) > 1 ? $parts[0] : 'general';
        });

        $teamMembers = User::where('type', 'staff')->with('roles')->orderBy('name')->get();

        return view('gc.roles.index', compact('pageTitle', 'description', 'roles', 'permissions', 'teamMembers'));
    }

    public function permissionsIndex()
    {
        $pageTitle = 'Manage System Permission Keys';
        $description = 'Add, view, and delete global permission keys used across custom roles.';

        $permissions = Permission::orderBy('name', 'asc')->paginate(15);

        return view('gc.roles.permissions', compact('pageTitle', 'description', 'permissions'));
    }

    public function storePermission(Request $request)
    {
        $request->validate([
            'permission_key' => 'required|string|max:100|min:3',
        ]);

        $permissionKey = strtolower(trim(preg_replace('/\s+/', '-', $request->permission_key)));

        if (Permission::where('name', $permissionKey)->exists()) {
            return redirect()->back()->with('error', "Permission key '{$permissionKey}' already exists.");
        }

        Permission::create([
            'name' => $permissionKey,
            'guard_name' => 'web'
        ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->back()->with('success', "Permission key '{$permissionKey}' created successfully!");
    }

    public function destroyPermission(Permission $permission)
    {
        $name = $permission->name;
        $permission->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->back()->with('success', "Permission key '{$name}' deleted successfully!");
    }

    public function storeRole(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $role = Role::create(['name' => $request->name, 'guard_name' => 'web']);

        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->back()->with('success', "Role '{$role->name}' created successfully!");
    }

    public function updateRole(Request $request, Role $role)
    {
        if ($role->name === 'GC Admin') {
            return redirect()->back()->with('error', 'The primary GC Admin role permissions cannot be altered.');
        }

        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $role->id,
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $role->update(['name' => $request->name]);
        $role->syncPermissions($request->permissions ?? []);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->back()->with('success', "Role '{$role->name}' updated successfully!");
    }

    public function destroyRole(Role $role)
    {
        if (in_array($role->name, ['GC Admin', 'Owner', 'Subcontractor'])) {
            return redirect()->back()->with('error', 'Core system roles cannot be deleted.');
        }

        $role->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->back()->with('success', 'Role deleted successfully.');
    }

    public function assignUserRole(Request $request, User $user)
    {
        $request->validate([
            'roles' => 'required|array',
            'roles.*' => 'exists:roles,name',
        ]);

        $user->syncRoles($request->roles);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->back()->with('success', "Roles updated for {$user->name}!");
    }
}