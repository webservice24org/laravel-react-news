<?php

namespace App\Http\Controllers\Frontend;

use Carbon\Carbon;

class MonthlyNewsController extends BaseFrontendController
{
    public function current()
    {
        $currentMonthSlug = strtolower(
            Carbon::now(config('app.timezone'))->format('F-y')
        );

        return redirect()->route('monthly-news.show', $currentMonthSlug);
    }

    public function show(string $monthYear)
    {
        $month = Carbon::createFromFormat('!F-y', strtolower($monthYear), config('app.timezone'));

        abort_unless($month instanceof Carbon, 404);

        $month = $month->startOfMonth();
        $title = $month->format('F Y');

        return view('frontend.monthly-news', $this->frontend([
            'monthlyArchiveTitle' => $title,
            'monthlyArchiveSlug' => strtolower($month->format('F-y')),
            'archive' => $this->newsService->monthArchive($month),
            'previousMonthSlug' => strtolower($month->copy()->subMonth()->format('F-y')),
            'nextMonthSlug' => strtolower($month->copy()->addMonth()->format('F-y')),
        ]));
    }
}
