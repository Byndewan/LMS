<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\PermissionExport;
use App\Imports\PermissionImport;
use App\Models\User;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function AllPermission()
    {
        $permissions = Permission::all();
        return view('admin.backend.pages.permission.all_permission', compact('permissions'));
    }

    public function AddPermission()
    {
        return view('admin.backend.pages.permission.add_permission');
    }

    private const SUPER_ADMIN = 'Super Admin';

    /** Spatie caches permissions; drop the cache after every change so it applies at once. */
    private function flushPermissionCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function done(string $route, string $message)
    {
        $this->flushPermissionCache();

        return redirect()->route($route)->with(['message' => $message, 'alert-type' => 'success']);
    }

    public function StorePermission(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('permissions', 'name')->where('guard_name', 'web')],
            'group_name' => ['required', 'string', 'max:100'],
        ]);

        Permission::create([
            'name' => $request->name,
            'group_name' => $request->group_name,
            'guard_name' => 'web',
        ]);

        return $this->done('all.permission', 'Permission Created Successfully!');
    }

    public function EditPermission($id)
    {
        $permission = Permission::findOrFail($id);
        return view('admin.backend.pages.permission.edit_permission', compact('permission'));
    }

    public function UpdatePermission(Request $request)
    {
        $permission = Permission::findOrFail($request->id);
        $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('permissions', 'name')->where('guard_name', 'web')->ignore($permission->id)],
            'group_name' => ['required', 'string', 'max:100'],
        ]);

        $permission->update([
            'name' => $request->name,
            'group_name' => $request->group_name,
        ]);

        return $this->done('all.permission', 'Permission Updated Successfully!');
    }

    public function DeletePermission($id)
    {
        Permission::findOrFail($id)->delete();

        return $this->done('all.permission', 'Permission Deleted Successfully!');
    }

    public function ImportPermission()
    {
        return view('admin.backend.pages.permission.import_permission');
    }

    public function Export()
    {
        return Excel::download(new PermissionExport, 'permission.xlsx');
    }

    public function Import(Request $request)
    {
        $request->validate([
            'import_file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:2048'],
        ]);

        Excel::import(new PermissionImport, $request->file('import_file'));

        return $this->done('all.permission', 'Permission Imported Successfully!');
    }

    ///// All Role Method

    public function AllRoles()
    {
        $roles = Role::all();
        return view('admin.backend.pages.roles.all_roles', compact('roles'));
    }

    public function AddRoles()
    {
        return view('admin.backend.pages.roles.add_roles');
    }

    public function StoreRoles(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->where('guard_name', 'web')],
        ]);

        Role::create(['name' => $request->name, 'guard_name' => 'web']);

        return $this->done('all.roles', 'Role Added Successfully!');
    }

    public function EditRoles($id)
    {
        $roles = Role::findOrFail($id);
        return view('admin.backend.pages.roles.edit_roles', compact('roles'));
    }

    public function UpdateRoles(Request $request)
    {
        $role = Role::findOrFail($request->id);
        abort_if($role->name === self::SUPER_ADMIN, 403, 'The Super Admin role cannot be renamed.');

        $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($role->id)],
        ]);

        $role->update(['name' => $request->name]);

        return $this->done('all.roles', 'Role Updated Successfully!');
    }

    public function DeleteRoles($id)
    {
        $role = Role::findOrFail($id);
        abort_if($role->name === self::SUPER_ADMIN, 403, 'The Super Admin role cannot be deleted.');

        $role->delete();

        return $this->done('all.roles', 'Role Deleted Successfully!');
    }

    /// Add Roles Permission

    public function AddRolesPermission()
    {
        $roles = Role::all();
        $permissions = Permission::all();
        $permission_groups = User::getpermissionGroups();

        return view('admin.backend.pages.rolesetup.add_roles_permission',compact('roles','permission_groups','permissions'));
    }

    public function StoreRolesPermission(Request $request)
    {
        $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'permission' => ['required', 'array'],
            'permission.*' => ['integer', 'exists:permissions,id'],
        ]);

        // givePermissionTo skips permissions the role already has (no duplicate rows).
        $role = Role::findOrFail($request->role_id);
        $role->givePermissionTo(Permission::whereIn('id', $request->permission)->get());

        return $this->done('all.roles.permission', 'Role Permission Added Successfully!');
    }

    public function AllRolesPermission()
    {
        $roles = Role::all();
        return view('admin.backend.pages.rolesetup.all_roles_permission',compact('roles'));
    }

    public function AdminEditRoles($id)
    {
        $role = Role::findOrFail($id);
        $permissions = Permission::all();
        $permission_groups = User::getpermissionGroups();

        return view('admin.backend.pages.rolesetup.edit_roles_permission',compact('role','permission_groups','permissions'));
    }

    public function AdminRolesUpdate(Request $request, $id)
    {
        $role = Role::findOrFail($id);
        $request->validate([
            'permission' => ['nullable', 'array'],
            'permission.*' => ['integer', 'exists:permissions,id'],
        ]);

        // No boxes ticked = the role has no permissions (previously this was ignored).
        $role->syncPermissions(Permission::whereIn('id', $request->input('permission', []))->get());

        return $this->done('all.roles.permission', 'Role Permission Updated Successfully!');
    }

    /** "Delete" on the role-permission page removes the role's permissions, not the role. */
    public function AdminDeleteRoles($id)
    {
        $role = Role::findOrFail($id);
        $role->syncPermissions([]);
        $this->flushPermissionCache();

        return redirect()->back()->with(['message' => 'Role Permission Deleted Successfully!', 'alert-type' => 'success']);
    }
}
