<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const GRANULAR_PERMISSIONS = [
        'news.posts.view',
        'news.posts.view.all',
        'news.posts.create',
        'news.posts.edit',
        'news.posts.delete',
        'news.posts.publish',
        'news.posts.manage.own',
        'roles.manage',
    ];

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

        $roles = config('admin_access.roles', []);
        foreach ($roles as $roleName => $permissions) {
            $role = Role::query()->where('name', $roleName)->where('guard_name', 'web')->first();
            if ($role) {
                $role->revokePermissionTo(self::GRANULAR_PERMISSIONS);
            }
        }

        $ids = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', self::GRANULAR_PERMISSIONS)
            ->pluck('id');

        $roleTable = config('permission.table_names.role_has_permissions', 'role_has_permissions');
        $modelTable = config('permission.table_names.model_has_permissions', 'model_has_permissions');
        if (! DB::table($roleTable)->whereIn('permission_id', $ids)->exists()
            && ! DB::table($modelTable)->whereIn('permission_id', $ids)->exists()) {
            Permission::query()->whereIn('id', $ids)->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
