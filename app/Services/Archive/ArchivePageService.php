<?php

namespace App\Services\Archive;

use App\Models\Advertisement;

class ArchivePageService
{
    public static function make(
        string $title,
        $archive,
        array $breadcrumb = [],
        ?string $description = null,
        array $extra = [],
        ?Advertisement $belowGridAd = null,
    ): array {

        return array_merge([

            'pageTitle' => $title,

            'pageDescription' => $description,

            'breadcrumb' => $breadcrumb,

            'archive' => $archive,
            'belowGridAd' => $belowGridAd,

        ], $extra);

    }
}
