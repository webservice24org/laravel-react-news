<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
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

        Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $permissionNames)
            ->whereDoesntHave('roles')
            ->whereDoesntHave('users')
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
