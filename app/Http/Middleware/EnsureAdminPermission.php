<?php

namespace App\Http\Middleware;

use App\Models\NewsPost;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureAdminPermission
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $routeName = $request->route()?->getName();

        abort_unless($user instanceof User, 401);
        abort_unless(is_string($routeName), 403);

        $permission = $this->permissionFor($routeName);

        // A missing mapping fails closed so a newly-added admin route cannot
        // accidentally become available to every authenticated role.
        if (! is_string($permission) || $permission === '') {
            abort(403);
        }

        if (! $user->hasRole('Admin') && ! $user->can($permission)) {
            abort(403);
        }

        if (str_starts_with($permission, 'news.posts.')
            && $user->can('news.posts.manage.own')
            && ! $user->can('news.posts.view.all')) {
            $this->authorizeOwnNewsAction($request, $user);
        }

        return $next($request);
    }

    private function authorizeOwnNewsAction(Request $request, User $user): void
    {
        $routeName = $request->route()?->getName();
        $allowedRoutes = [
            'admin.news-posts.index',
            'admin.news-posts.create',
            'admin.news-posts.store',
            'admin.news-posts.edit',
            'admin.news-posts.update',
            'admin.uploads.images',
        ];

        if ($user->can('news.posts.delete')) {
            $allowedRoutes[] = 'admin.news-posts.destroy';
            $allowedRoutes[] = 'admin.news-posts.bulk-destroy';
        }

        if ($user->can('news.posts.publish')) {
            $allowedRoutes[] = 'admin.news-posts.toggle-active';
        }

        abort_unless(is_string($routeName) && in_array($routeName, $allowedRoutes, true), 403);

        $newsPost = $request->route('newsPost');

        if ($newsPost instanceof NewsPost) {
            abort_unless((int) $newsPost->user_id === (int) $user->getKey(), 403);
        }

        if ($routeName === 'admin.news-posts.bulk-destroy') {
            $ids = $request->input('ids', []);
            abort_unless(is_array($ids), 403);
            abort_unless(
                NewsPost::query()
                    ->whereIn('id', $ids)
                    ->where(function ($query) use ($user) {
                        $query->whereNull('user_id')
                            ->orWhere('user_id', '!=', $user->getKey());
                    })
                    ->doesntExist(),
                403
            );
        }
    }

    private function permissionFor(string $routeName): ?string
    {
        $routes = config('admin_access.route_permissions', []);
        $matches = [];

        foreach ($routes as $route => $permission) {
            if ($routeName === $route || (str_ends_with($route, '.') && str_starts_with($routeName, $route))) {
                $matches[$route] = $permission;
            }
        }

        if ($matches === []) {
            return null;
        }

        uksort($matches, static fn (string $left, string $right): int => strlen($right) <=> strlen($left));

        $permission = reset($matches);

        return is_string($permission) ? $permission : null;
    }
}
