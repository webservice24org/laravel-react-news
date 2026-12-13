<?php

namespace App\Http\Controllers\Frontend;

use App\Models\Page;

class FrontPageController extends BaseFrontendController
{
    public function show(string $slug)
    {
        $page = Page::where('slug', $slug)
            ->where('status', true)
            ->firstOrFail();

        return view(
            'frontend.page',
            $this->frontend([
                'page' => $page,
            ])
        );

    }
}
