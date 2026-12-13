<?php

namespace App\Http\Controllers\Frontend;

use App\Services\Archive\ArchivePageService;

class AuthorController extends BaseFrontendController
{
    /**
     * Author Archive
     */
    public function show(int $id)
    {
        $author = $this->newsService->findAuthor($id);

        return $this->archivePage(

            ArchivePageService::make(

                title: $author->name,

                archive: $this->newsService->authorArchive($author),
                belowGridAd: $this->advertisementService->archiveBottom(),

                extra: [
                    'author' => $author,
                ]

            )

        );
    }

    /**
     * Top Writers
     */
    public function topWriters()
    {
        return view(
            'frontend.authors.top-writers',
            $this->frontend([

                'pageTitle' => 'Top Writers',

                'authors' => $this->newsService->topWriters(),

            ])
        );
    }
}
