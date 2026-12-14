<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FrontendSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class SingleNewsSettingsController extends Controller
{
    public function edit()
    {
        return Inertia::render(
            'Admin/Settings/SingleNewsSettings',
            [
                'setting' => FrontendSetting::query()->first(),
            ]
        );
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'single_news_layout' => ['required', 'in:layout_1,layout_2'],
            'single_news_show_meta_below_header' => ['required', 'boolean'],
            'single_news_show_breadcrumb' => ['required', 'boolean'],
            'single_news_show_previous_next' => ['required', 'boolean'],
            'single_news_show_related_news' => ['required', 'boolean'],
            'single_news_show_author_card' => ['required', 'boolean'],
            'single_news_show_guest_comments' => ['required', 'boolean'],
        ]);

        FrontendSetting::query()->updateOrCreate(
            ['id' => 1],
            $validated
        );

        Cache::forget('frontend.settings');

        return back()->with(
            'success',
            'Single news settings updated successfully.'
        );
    }
}
