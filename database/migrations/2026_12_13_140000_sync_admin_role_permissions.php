<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (config('admin_access.permissions', []) as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (config('admin_access.roles', []) as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->givePermissionTo($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissionNames = config('admin_access.permissions', []);

        foreach (config('admin_access.roles', []) as $roleName => $permissions) {
            $role = Role::query()
                ->where('name', $roleName)
                ->where('guard_name', 'web')
                ->first();

            if ($role) {
                $role->revokePermissionTo($permissions);
            }
        }

        $permissionIds = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $permissionNames)
            ->pluck('id');

        $rolePermissionTable = config('permission.table_names.role_has_permissions', 'role_has_permissions');
        $modelPermissionTable = config('permission.table_names.model_has_permissions', 'model_has_permissions');
        $hasRoleAssignments = DB::table($rolePermissionTable)->whereIn('permission_id', $permissionIds)->exists();
        $hasDirectAssignments = DB::table($modelPermissionTable)->whereIn('permission_id', $permissionIds)->exists();

        if (! $hasRoleAssignments && ! $hasDirectAssignments) {
            Permission::query()->whereIn('id', $permissionIds)->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
