<?php

namespace App\Http\Controllers\Frontend;

use App\Models\Category;
use App\Models\SubCategory;
use App\Services\Archive\ArchivePageService;

class FrontCategoryController extends BaseFrontendController
{
    /**
     * Category Archive
     */
    public function show(Category $category)
    {
        return $this->archivePage(

            ArchivePageService::make(

                title: $category->name,

                archive: $this->newsService->categoryArchive($category),
                belowGridAd: $this->advertisementService->archiveBottom($category),

                breadcrumb: [
                    [
                        'title' => $category->name,
                        'url' => route(
                            'category.show',
                            $category->slug
                        ),
                    ],
                ],

                extra: [
                    'category' => $category,
                ]

            )

        );
    }

    /**
     * Sub Category Archive
     */
    public function subCategory(
        Category $category,
        SubCategory $subCategory
    ) {
        abort_unless(
            $subCategory->category_id === $category->id,
            404
        );

        return $this->archivePage(

            ArchivePageService::make(

                title: $subCategory->name,

                archive: $this->newsService->subCategoryArchive($subCategory),
                belowGridAd: $this->advertisementService->archiveBottom($category),

                breadcrumb: [
                    [
                        'title' => $category->name,
                        'url' => route(
                            'category.show',
                            $category->slug
                        ),
                    ],
                    [
                        'title' => $subCategory->name,
                        'url' => route(
                            'subcategory.show',
                            [
                                'category' => $category->slug,
                                'subCategory' => $subCategory->slug,
                            ]
                        ),
                    ],
                ],

                extra: [
                    'category' => $category,
                    'subCategory' => $subCategory,
                ]

            )

        );
    }
}
