<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionController extends Controller
{
    public function index()
    {
        $catalog = config('admin_access.permissions', []);
        $groups = [
            'Dashboard' => ['dashboard.view'],
            'Users and roles' => ['users.manage', 'roles.manage'],
            'News posts' => [
                'news.posts.view',
                'news.posts.view.all',
                'news.posts.create',
                'news.posts.edit',
                'news.posts.delete',
                'news.posts.publish',
                'news.posts.manage.own',
            ],
            'News taxonomy' => ['taxonomy.manage'],
            'Video news' => ['videos.manage'],
            'Comments' => ['comments.moderate'],
            'Locations' => ['locations.manage'],
            'Homepage and magazine' => ['frontend.manage', 'magazine.manage'],
            'Analytics' => ['analytics.view'],
            'Advertisements' => ['ads.manage'],
            'Pages' => ['pages.manage'],
            'SEO' => ['seo.manage'],
            'Settings and system' => ['settings.manage', 'system.manage'],
        ];

        $permissionGroups = collect($groups)->map(function (array $names, string $title) use ($catalog) {
            return [
                'title' => $title,
                'permissions' => collect($names)
                    ->filter(fn (string $name) => in_array($name, $catalog, true))
                    ->map(fn (string $name) => [
                        'name' => $name,
                        'label' => Str::of($name)->replace('.', ' ')->title()->toString(),
                    ])->values(),
            ];
        })->filter(fn (array $group) => $group['permissions']->isNotEmpty())->values();

        return Inertia::render('Admin/Roles/Index', [
            'roles' => Role::query()
                ->with('permissions:id,name')
                ->where('guard_name', 'web')
                ->orderBy('name')
                ->get()
                ->map(fn (Role $role) => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'permissions' => $role->permissions->pluck('name')->values(),
                    'protected' => $role->name === 'Admin',
                ]),
            'permissionGroups' => $permissionGroups,
        ]);
    }

    public function update(Request $request, Role $role)
    {
        abort_unless($role->guard_name === 'web', 404);
        abort_unless($role->name !== 'Admin', 403);

        $data = $request->validate([
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', Rule::in(config('admin_access.permissions', []))],
        ]);

        foreach ($data['permissions'] as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        $role->syncPermissions($data['permissions']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', 'Role permissions updated successfully.');
    }
}
