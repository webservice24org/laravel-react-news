<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Homepage\HomepageLayoutRegistry;
use App\Http\Controllers\Controller;
use App\Models\HomepageLayout;
use App\Models\NewsPost;
use Illuminate\Http\Response;

final class HomepagePreviewController extends Controller
{
    public function __invoke(string $layout, HomepageLayoutRegistry $registry): Response
    {
        $definition = $registry->find($layout);
        abort_if($definition === null || $layout !== 'classic-news', 404);
        abort_unless(view()->exists($definition->view), 404);
        abort_unless(HomepageLayout::query()->where('key', $layout)->where('status', 'ready')->exists(), 404);

        $news = NewsPost::query()->where('status', 'published')->where('is_active', true)
            ->whereNotNull('published_at')->where('published_at', '<=', now())
            ->orderByDesc('published_at');

        return response()->view('frontend.homepages.secure-preview', [
            'name' => $definition->name,
            'ticker' => (clone $news)->limit(10)->get(),
            'lead' => (clone $news)->where('is_lead', true)->limit(10)->get(),
            'subLead' => (clone $news)->where('is_sub_lead', true)->limit(5)->get(),
        ], 200, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'",
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
