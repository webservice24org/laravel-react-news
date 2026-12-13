<?php

namespace App\Http\Controllers\Frontend;

use App\Helpers\DateHelper;
use App\Services\Archive\ArchivePageService;

class ArchiveController extends BaseFrontendController
{
    /**
     * Archive by Date
     */
    public function show(string $date)
    {
        return $this->archivePage(

            ArchivePageService::make(

                title: 'আর্কাইভ : '.DateHelper::displayDate($date),

                archive: $this->newsService->archiveByDate($date),
                belowGridAd: $this->advertisementService->archiveBottom(),

                breadcrumb: [
                    [
                        'title' => 'Archive',
                        'url' => route(
                            'archive.show',
                            $date
                        ),
                    ],
                ],

                extra: [
                    'archiveDate' => $date,
                ]

            )

        );
    }
}
