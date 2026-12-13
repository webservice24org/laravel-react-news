<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class MagazineWorkspaceController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasRole('Admin'), 403);

        return Inertia::render('Admin/MagazineEditions/Index', [
            'apiBase' => route('admin.magazine-editions.index', absolute: false),
            'workspaceUrl' => route('admin.magazine-workspace.index', absolute: false),
            'timezone' => 'Asia/Dhaka',
        ]);
    }
}
