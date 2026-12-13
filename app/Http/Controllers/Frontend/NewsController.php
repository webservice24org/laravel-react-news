<?php

namespace App\Http\Controllers\Frontend;

use App\Models\NewsPost;
use App\Services\News\PdfService;
use App\Services\NewsComments\PublicNewsCommentService;
use Illuminate\Support\Str;

class NewsController extends BaseFrontendController
{
    /**
     * Display a single news article.
     */
    public function show(NewsPost $news)
    {
        $news = $this->newsService->loadNews($news);
        $comments = app(PublicNewsCommentService::class)
            ->paginate($news);

        return view(
            'frontend.news',
            $this->frontend([

                'news' => $news,
                'comments' => $comments,

                'latestNews' => $this->newsService->latestForSidebar(
                    6,
                    $news->id
                ),

                'mostViewedNews' => $this->newsService->mostViewedForSidebar(
                    6,
                    $news->id
                ),

                'relatedNews' => $this->newsService->related(
                    $news,
                    6
                ),

                'previousNews' => $this->newsService->previous($news),

                'nextNews' => $this->newsService->next($news),

                'seo' => [
                    'url' => url()->current(),
                    'site_url' => config('app.url'),
                ],

            ])
        );
    }

    /**
     * Download news as PDF.
     */
    public function downloadPdf(string $slug)
    {
        $news = $this->newsService->findBySlug($slug);

        $html = view('news.pdf', compact('news'))->render();

        $pdf = PdfService::make();

        $pdf->WriteHTML($html);

        return response(
            $pdf->Output(
                Str::slug($news->news_title).'.pdf',
                'S'
            ),
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.
                    Str::slug($news->news_title).
                    '.pdf"',
            ]
        );
    }
}
