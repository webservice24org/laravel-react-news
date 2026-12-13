<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NewsCommentAnalyticsExportRequest;
use App\Services\NewsComments\NewsCommentAnalyticsExportService;
use App\Services\NewsComments\NewsCommentAnalyticsFilters;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NewsCommentAnalyticsExportController extends Controller
{
    public function __invoke(
        NewsCommentAnalyticsExportRequest $request,
        NewsCommentAnalyticsExportService $export
    ): StreamedResponse {
        $validated = $request->validated();

        if ($validated['report'] === 'comparison') {
            $validated['compare'] = true;
        }

        $filters = NewsCommentAnalyticsFilters::fromValidated(
            $validated
        );

        return $export->download(
            $filters,
            $validated['report']
        );
    }
}
