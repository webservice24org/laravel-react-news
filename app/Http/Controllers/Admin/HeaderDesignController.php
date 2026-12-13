<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HeaderSetting;
use App\Services\Frontend\HeaderDesignResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class HeaderDesignController extends Controller
{
    public function index(HeaderDesignResolver $headerDesignResolver): Response
    {

        return Inertia::render('Admin/HeaderDesigns/Index', [
            'activeDesign' => HeaderSetting::activeDesign(),
            'isEnabled' => $headerDesignResolver->isEnabled(),

            'availableDesigns' => [
                [
                    'key' => HeaderSetting::DESIGN_ONE,
                    'name' => 'Design 1',
                    'description' => 'Existing red header with logo and navigation.',
                ],
                [
                    'key' => HeaderSetting::DESIGN_TWO,
                    'name' => 'Design 2',
                    'description' => 'White masthead with centered logo and red navigation.',
                ],
            ],
        ]);
    }

    public function update(
        Request $request,
        HeaderDesignResolver $headerDesignResolver
    ): RedirectResponse {

        if (! Schema::hasColumn('header_settings', 'is_enabled')) {
            return back()->withErrors([
                'is_enabled' => 'Run the Header visibility migration before saving this setting.',
            ]);
        }

        $validated = $request->validate([
            'active_design' => [
                'required',
                'string',
                Rule::in(HeaderSetting::availableDesigns()),
            ],
            'is_enabled' => ['required', 'boolean'],
        ]);

        HeaderSetting::current()->update([
            'active_design' => $validated['active_design'],
            'is_enabled' => $validated['is_enabled'],
        ]);

        $headerDesignResolver->clearCache();

        return back()->with(
            'success',
            'Frontend header design updated successfully.'
        );
    }
}
