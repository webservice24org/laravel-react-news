<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use IlluminateHttpRequest;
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
        abort_unless(is_string($permission) && $permission !== '', 403);
        abort_unless($user->hasRole('Admin') || $user->can($permission), 403);

        return $next($request);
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
