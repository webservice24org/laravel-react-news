<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LeadDesignSetting;
use App\Services\Frontend\LeadDesignResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LeadDesignController extends Controller
{
    public function index(): Response
    {

        return Inertia::render('Admin/LeadDesigns/Index', [
            'activeDesign' => LeadDesignSetting::activeDesign(),

            'availableDesigns' => [
                [
                    'value' => LeadDesignSetting::DESIGN_ONE,
                    'label' => 'Design 1',
                    'description' => 'Existing lead news layout with main, grid and sub-lead news.',
                ],
                [
                    'value' => LeadDesignSetting::DESIGN_TWO,
                    'label' => 'Design 2',
                    'description' => 'Three-column lead layout with a large featured article and four supporting stories.',
                ],
            ],
        ]);
    }

    public function update(
        Request $request,
        LeadDesignResolver $leadDesignResolver
    ): RedirectResponse {

        $validated = $request->validate([
            'active_design' => [
                'required',
                'string',
                Rule::in(LeadDesignSetting::availableDesigns()),
            ],
        ]);

        LeadDesignSetting::current()->update([
            'active_design' => $validated['active_design'],
        ]);

        $leadDesignResolver->clearCache();

        return back()->with(
            'success',
            'Lead news design updated successfully.'
        );
    }
}
