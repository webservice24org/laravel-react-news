<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Homepage\HomepageLayoutKey;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ActivateHomepageRequest;
use App\Http\Requests\Admin\RestoreHomepageRequest;
use App\Models\HomepageSetting;
use App\Models\User;
use App\Services\Frontend\HomepageLayoutActivationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class HomepageActivationController extends Controller
{
    public function activate(ActivateHomepageRequest $request, HomepageLayoutActivationService $service): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $changed = $service->activate($actor, HomepageLayoutKey::from($request->string('layout')->toString()), $request->integer('version'));

        return redirect()->route('admin.homepage-designs.index')->with('success', $changed ? 'Homepage selection saved.' : 'Homepage already selected.');
    }

    public function restore(RestoreHomepageRequest $request, HomepageLayoutActivationService $service): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $changed = $service->restore($actor, $request->integer('history_id'), $request->integer('version'));

        return redirect()->route('admin.homepage-designs.index')->with('success', $changed ? 'Homepage selection restored.' : 'Homepage already selected.');
    }

    public function history(Request $request): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->hasRole('Admin'), 403);
        $request->validate(['page' => ['sometimes', 'integer', 'min:1', 'max:100000']]);
        $setting = HomepageSetting::query()->findOrFail(HomepageSetting::SINGLETON_ID);
        $history = DB::table('homepage_layout_activations as events')
            ->join('homepage_layouts as previous', 'previous.id', '=', 'events.previous_layout_id')
            ->join('homepage_layouts as target', 'target.id', '=', 'events.new_layout_id')
            ->select('events.id', 'previous.key as previous_layout', 'target.key as new_layout', 'events.user_id', 'events.action', 'events.previous_version', 'events.new_version', 'events.restored_from_id', 'events.created_at')
            ->orderByDesc('events.new_version')->paginate(20);

        return response()->json(['version' => $setting->version, 'history' => $history])->header('Cache-Control', 'private, no-store');
    }
}
