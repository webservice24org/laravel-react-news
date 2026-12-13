<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSocialCardTemplateRequest;
use App\Http\Requests\Admin\UpdateSocialCardTemplateRequest;
use App\Models\Logo;
use App\Models\NewsPost;
use App\Models\SocialCardTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class SocialCardTemplateController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Inertia::render(
            'Admin/SocialCardTemplates/Index',
            [
                'templates' => SocialCardTemplate::latest()->get(),
            ]
        );
    }

    public function create()
    {
        $logo = Logo::query()
            ->select([
                'type',
                'path',
                'alt',
            ])
            ->where('type', 'header')
            ->first();

        return Inertia::render(
            'Admin/SocialCardTemplates/Editor',
            [
                'mode' => 'template',

                'template' => null,

                'previewNews' => $this->getPreviewNews(),

                'previewLogo' => $logo
                    ? [
                        'type' => $logo->type,

                        'path' => $logo->path,

                        'url' => Storage::url(
                            $logo->path
                        ),

                        'alt' => $logo->alt,
                    ]
                    : null,

                'previewData' => null,
            ]
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(
        StoreSocialCardTemplateRequest $request
    ) {
        $validated = $request->validated();

        $newsPostId =
            $validated['news_post_id'] ?? null;

        unset(
            $validated['news_post_id']
        );

        $template =
            SocialCardTemplate::create(
                $validated
            );

        if ($newsPostId) {
            NewsPost::where(
                'id',
                $newsPostId
            )->update([
                'social_card_template_id' => $template->id,
            ]);
        }

        if ($newsPostId) {
            return redirect()
                ->route(
                    'admin.news-posts.social-card.create',
                    $newsPostId
                )
                ->with(
                    'success',
                    'Social card template saved.'
                );
        }

        return redirect()
            ->route(
                'admin.social-card-templates.edit',
                $template
            )
            ->with(
                'success',
                'Template saved.'
            );
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(
        SocialCardTemplate $socialCardTemplate
    ) {
        /*
        * Find the news post that uses this template.
        *
        * news_posts.social_card_template_id
        * points to social_card_templates.id
        */
        $newsPost = NewsPost::query()
            ->with([
                'categories:id,name',
            ])
            ->where(
                'social_card_template_id',
                $socialCardTemplate->id
            )
            ->first();

        $logo = Logo::query()
            ->select([
                'type',
                'path',
                'alt',
            ])
            ->where('type', 'header')
            ->first();

        /*
        * If this template belongs to a news post,
        * reopen it in NEWS mode with the original news.
        */
        if ($newsPost) {
            return Inertia::render(
                'Admin/SocialCardTemplates/Editor',
                [
                    'mode' => 'news',

                    'news' => $newsPost,

                    'template' => $socialCardTemplate,

                    'previewNews' => $this->getPreviewNews(),

                    'previewLogo' => $logo
                        ? [
                            'type' => $logo->type,

                            'path' => $logo->path,

                            'url' => Storage::url(
                                $logo->path
                            ),

                            'alt' => $logo->alt,
                        ]
                        : null,

                    'previewData' => [
                        'title' => $newsPost->news_title,

                        'category' => $newsPost->categories
                            ->pluck('name')
                            ->implode(', '),

                        'published_at' => $newsPost->published_at,

                        'website' => config('app.url'),

                        'logo' => $logo
                            ? [
                                'type' => $logo->type,

                                'path' => $logo->path,

                                'url' => Storage::url(
                                    $logo->path
                                ),

                                'alt' => $logo->alt,
                            ]
                            : null,

                        'featured_image' => $newsPost->news_thumbnail
                                ? Storage::url(
                                    $newsPost->news_thumbnail
                                )
                                : '',
                    ],
                ]
            );
        }

        /*
        * Normal template.
        *
        * This template was created from the
        * Template List rather than from a NewsPost.
        */
        return Inertia::render(
            'Admin/SocialCardTemplates/Editor',
            [
                'mode' => 'template',

                'news' => null,

                'template' => $socialCardTemplate,

                'previewNews' => $this->getPreviewNews(),

                'previewLogo' => $logo
                    ? [
                        'type' => $logo->type,

                        'path' => $logo->path,

                        'url' => Storage::url(
                            $logo->path
                        ),

                        'alt' => $logo->alt,
                    ]
                    : null,

                'previewData' => null,
            ]
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        UpdateSocialCardTemplateRequest $request,
        SocialCardTemplate $socialCardTemplate
    ) {
        $validated =
            $request->validated();

        $newsPostId =
            $validated['news_post_id'] ?? null;

        unset(
            $validated['news_post_id']
        );

        $socialCardTemplate->update(
            $validated
        );

        if ($newsPostId) {
            NewsPost::where(
                'id',
                $newsPostId
            )->update([
                'social_card_template_id' => $socialCardTemplate->id,
            ]);

            return redirect()
                ->route(
                    'admin.news-posts.social-card.create',
                    $newsPostId
                )
                ->with(
                    'success',
                    'Social card updated.'
                );
        }

        return back()->with(
            'success',
            'Template updated.'
        );
    }

    public function duplicate(SocialCardTemplate $socialCardTemplate)
    {
        /*
        * Create a completely independent copy of the template.
        *
        * The original ID is not copied because replicate()
        * creates a new model instance without the primary key.
        */
        $duplicate = $socialCardTemplate->replicate([
            'name',
            'slug',
            'created_at',
        ]);

        /*
        * Remove an existing "Copy" suffix.
        *
        * Examples:
        *
        * "News Template"
        *     -> "News Template"
        *
        * "News Template Copy"
        *     -> "News Template"
        *
        * "News Template Copy 2"
        *     -> "News Template"
        */
        $baseName = preg_replace(
            '/\s+Copy(?:\s+\d+)?$/i',
            '',
            $socialCardTemplate->name
        );

        $baseName = trim($baseName);

        /*
        * Safety fallback in case the original name consists
        * entirely of the matched suffix.
        */
        if ($baseName === '') {
            $baseName = $socialCardTemplate->name;
        }

        /*
        * Generate a unique template name.
        *
        * Example:
        *
        * News Template Copy
        * News Template Copy 2
        * News Template Copy 3
        */
        $name = $baseName.' Copy';

        $counter = 2;

        while (
            SocialCardTemplate::where('name', $name)->exists()
        ) {
            $name = $baseName.' Copy '.$counter;

            $counter++;
        }

        /*
        * Generate a unique slug from the final name.
        *
        * Example:
        *
        * news-template-copy
        * news-template-copy-2
        * news-template-copy-3
        */
        $baseSlug = Str::slug($name);

        $slug = $baseSlug;

        $counter = 2;

        while (
            SocialCardTemplate::where('slug', $slug)->exists()
        ) {
            $slug = $baseSlug.'-'.$counter;

            $counter++;
        }

        /*
        * Set the new identity.
        */
        $duplicate->name = $name;

        $duplicate->slug = $slug;

        /*
        * Save as a completely independent template.
        *
        * The news_posts relationship is intentionally NOT copied.
        */
        $duplicate->save();

        /*
        * Open the duplicated template in the editor.
        */
        return redirect()
            ->route(
                'admin.social-card-templates.edit',
                $duplicate
            )
            ->with(
                'success',
                'Template duplicated successfully.'
            );

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(SocialCardTemplate $socialCardTemplate)
    {
        $socialCardTemplate->delete();

        return redirect()
            ->route('admin.social-card-templates.index')
            ->with(
                'success',
                'Template deleted successfully.'
            );
    }

    private function getPreviewNews()
    {
        return NewsPost::query()
            ->select([
                'id',
                'news_title',
                'news_thumbnail',
                'published_at',
            ])
            ->with([
                'categories:id,name',
            ])
            ->where('status', 'published')
            ->latest()
            ->take(10)
            ->get();
    }

    public function uploadBackgroundImage(
        Request $request,
        SocialCardTemplate $socialCardTemplate
    ): JsonResponse {
        $request->validate([
            'image' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],
        ]);

        /*
        * Get the current background image
        * before replacing it.
        */
        $document = $socialCardTemplate->template_json;

        $oldImage = null;

        if (
            is_array($document) &&
            isset($document['background']) &&
            is_array($document['background'])
        ) {
            $oldImage =
                $document['background']['image'] ?? null;
        }

        /*
        * Store the new image first.
        *
        * This is important: if storing the new image
        * fails, we don't delete the existing image.
        */
        $path = $request->file('image')->store(
            'social-card-backgrounds',
            'public'
        );

        /*
        * Delete the previous background image.
        *
        * Only delete files belonging to our
        * social-card-backgrounds directory.
        */
        if (
            $oldImage &&
            str_starts_with(
                $oldImage,
                '/storage/social-card-backgrounds/'
            )
        ) {
            $oldPath = str_replace(
                '/storage/',
                '',
                $oldImage
            );

            Storage::disk('public')->delete(
                $oldPath
            );
        }

        return response()->json([
            'path' => $path,
            'url' => Storage::url($path),
        ]);
    }

    public function uploadElementImage(
        Request $request
    ): JsonResponse {
        $request->validate([
            'image' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],

            'old_image' => [
                'nullable',
                'string',
            ],
        ]);

        $oldImage =
            $request->input('old_image');

        $path = $request
            ->file('image')
            ->store(
                'social-card-images',
                'public'
            );

        /*
         * Delete the previous custom image only
         * after the new image has successfully
         * been stored.
         */
        if ($oldImage) {
            $oldPath =
                parse_url(
                    $oldImage,
                    PHP_URL_PATH
                );

            if ($oldPath) {
                $oldPath =
                    ltrim(
                        $oldPath,
                        '/'
                    );

                /*
                 * Convert:
                 *
                 * /storage/social-card-images/foo.jpg
                 *
                 * into:
                 *
                 * social-card-images/foo.jpg
                 */
                if (
                    str_starts_with(
                        $oldPath,
                        'storage/'
                    )
                ) {
                    $oldPath =
                        substr(
                            $oldPath,
                            strlen('storage/')
                        );
                }

                /*
                 * Safety check:
                 *
                 * Only delete files inside
                 * social-card-images.
                 */
                if (
                    str_starts_with(
                        $oldPath,
                        'social-card-images/'
                    ) &&
                    Storage::disk('public')
                        ->exists($oldPath)
                ) {
                    Storage::disk('public')
                        ->delete($oldPath);
                }
            }
        }

        return response()->json([
            'path' => $path,

            'url' => Storage::url($path),
        ]);
    }

    private function getDefaultNewsSocialCardPreset(): string
    {
        return 'red-news-card';
    }
}
