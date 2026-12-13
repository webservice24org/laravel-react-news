<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureActiveAdminAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User && User::query()
            ->useWritePdo()
            ->whereKey($user->getKey())
            ->where('is_active', true)
            ->exists(), 403);

        return $next($request);
    }
}
