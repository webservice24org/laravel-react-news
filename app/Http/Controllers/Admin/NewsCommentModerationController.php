<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkModerateNewsCommentsRequest;
use App\Http\Requests\Admin\ModerateNewsCommentRequest;
use App\Models\NewsComment;
use App\Models\NewsPost;
use App\Models\User;
use App\Services\NewsComments\AdminNewsCommentDetailService;
use App\Services\NewsComments\BulkNewsCommentModerationService;
use App\Services\NewsComments\NewsCommentAuditHistoryService;
use App\Services\NewsComments\NewsCommentService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class NewsCommentModerationController extends Controller
{
    /**
     * Display the admin comment moderation dashboard.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => [
                'nullable',
                Rule::in([
                    'all',
                    'pending',
                    'approved',
                    'rejected',
                    'hidden',
                ]),
            ],
            'search' => [
                'nullable',
                'string',
                'max:150',
            ],
            'news_post_id' => [
                'nullable',
                'integer',
                Rule::exists('news_posts', 'id'),
            ],
            'reviewed_by' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id'),
            ],
            'date_from' => [
                'nullable',
                'date_format:Y-m-d',
            ],
            'date_to' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:date_from',
            ],
        ]);

        $status = $filters['status'] ?? 'pending';
        $search = trim($filters['search'] ?? '');

        $newsPostId = $filters['news_post_id'] ?? null;
        $reviewedBy = $filters['reviewed_by'] ?? null;
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        /*
         * Global statistics are independent of filters.
         */
        $counts = NewsComment::query()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS pending',
                [NewsComment::PENDING]
            )
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS approved',
                [NewsComment::APPROVED]
            )
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS rejected',
                [NewsComment::REJECTED]
            )
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS hidden',
                [NewsComment::HIDDEN]
            )
            ->first();

        /*
         * Comment listing with advanced filters.
         */
        $query = NewsComment::query()
            ->with([
                'newsPost:id,news_title,slug',
                'parent:id,guest_name',
                'reviewer:id,name',
            ])
            ->when(
                $status !== 'all',
                fn ($query) => $query->where(
                    'status',
                    $status
                )
            )
            ->when(
                $search !== '',
                function ($query) use ($search): void {
                    $query->where(
                        function ($query) use ($search): void {
                            $query
                                ->where(
                                    'guest_name',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhere(
                                    'guest_email',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhere(
                                    'body',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhereHas(
                                    'newsPost',
                                    fn ($newsQuery) => $newsQuery
                                        ->where(
                                            'news_title',
                                            'like',
                                            "%{$search}%"
                                        )
                                );
                        }
                    );
                }
            )
            ->when(
                $newsPostId !== null,
                fn ($query) => $query->where(
                    'news_post_id',
                    $newsPostId
                )
            )
            ->when(
                $reviewedBy !== null,
                fn ($query) => $query->where(
                    'reviewed_by',
                    $reviewedBy
                )
            )
            ->when(
                $dateFrom !== null,
                fn ($query) => $query->whereDate(
                    'created_at',
                    '>=',
                    $dateFrom
                )
            )
            ->when(
                $dateTo !== null,
                fn ($query) => $query->whereDate(
                    'created_at',
                    '<=',
                    $dateTo
                )
            );

        $comments = $query
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(
                static fn ($comment): array => [
                    'id' => $comment->id,
                    'guest_name' => $comment->guest_name,
                    'guest_email' => $comment->guest_email,
                    'body' => $comment->body,
                    'status' => $comment->status,
                    'parent_id' => $comment->parent_id,
                    'parent_name' => $comment->parent?->guest_name,

                    'created_at' => $comment->created_at
                        ? CarbonImmutable::parse(
                            $comment->created_at
                        )->toIso8601String()
                        : null,

                    'reviewed_at' => $comment->reviewed_at
                        ? CarbonImmutable::parse(
                            $comment->reviewed_at
                        )->toIso8601String()
                        : null,

                    'reviewer_name' => $comment->reviewer?->name,

                    'news' => $comment->newsPost ? [
                        'id' => $comment->newsPost->id,
                        'title' => $comment->newsPost->news_title,
                        'slug' => $comment->newsPost->slug,
                    ] : null,
                ]
            );

        /*
         * Article dropdown options.
         */
        $newsPosts = NewsPost::query()
            ->select([
                'id',
                'news_title',
            ])
            ->latest('id')
            ->limit(200)
            ->get()
            ->map(
                static fn ($post): array => [
                    'id' => $post->id,
                    'title' => $post->news_title,
                ]
            );

        /*
         * Moderator dropdown options.
         */
        $moderators = User::query()
            ->whereIn(
                'id',
                NewsComment::query()
                    ->whereNotNull('reviewed_by')
                    ->select('reviewed_by')
                    ->distinct()
            )
            ->orderBy('name')
            ->get([
                'id',
                'name',
            ]);

        /*
         * Admin role middleware handles authorization.
         */
        return Inertia::render(
            'Admin/NewsComments/Index',
            [
                'comments' => $comments,

                'filters' => [
                    'status' => $status,
                    'search' => $search,
                    'news_post_id' => $newsPostId,
                    'reviewed_by' => $reviewedBy,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ],

                'statistics' => [
                    'total' => (int) ($counts?->total ?? 0),
                    'pending' => (int) ($counts?->pending ?? 0),
                    'approved' => (int) ($counts?->approved ?? 0),
                    'rejected' => (int) ($counts?->rejected ?? 0),
                    'hidden' => (int) ($counts?->hidden ?? 0),
                ],

                'newsPosts' => $newsPosts,
                'moderators' => $moderators,

                'permissions' => [
                    'canModerate' => true,
                    'canDelete' => false,
                ],
            ]
        );
    }

    /**
     * Moderate an individual comment.
     */
    public function update(
        ModerateNewsCommentRequest $request,
        NewsComment $newsComment,
        NewsCommentService $service
    ): RedirectResponse {
        $data = $request->validated();

        $moderator = $request->user();

        if ($moderator === null) {
            abort(403);
        }

        $service->moderate(
            $newsComment,
            $data['status'],
            $moderator,
            'individual'
        );

        $messages = [
            NewsComment::APPROVED => 'মন্তব্যটি অনুমোদন করা হয়েছে।',
            NewsComment::REJECTED => 'মন্তব্যটি প্রত্যাখ্যান করা হয়েছে।',
            NewsComment::HIDDEN => 'মন্তব্যটি লুকানো হয়েছে।',
        ];

        return back()->with(
            'success',
            $messages[$data['status']]
        );
    }

    /**
     * Display comment details.
     */
    public function show(
        NewsComment $newsComment,
        AdminNewsCommentDetailService $detailService,
        NewsCommentAuditHistoryService $auditHistoryService
    ): Response {
        $auditHistory = $auditHistoryService
            ->paginate($newsComment)
            ->through(
                static fn ($audit): array => [
                    'id' => $audit->id,
                    'previous_status' => $audit->previous_status,
                    'new_status' => $audit->new_status,
                    'source' => $audit->source,

                    'moderator' => $audit->moderator ? [
                        'id' => $audit->moderator->id,
                        'name' => $audit->moderator->name,
                    ] : null,

                    'created_at' => $audit->created_at
                        ? CarbonImmutable::parse(
                            $audit->created_at
                        )->toIso8601String()
                        : null,
                ]
            );

        return Inertia::render(
            'Admin/NewsComments/Show',
            [
                'comment' => $detailService->detail($newsComment),
                'auditHistory' => $auditHistory,

                'permissions' => [
                    'canModerate' => true,
                ],
            ]
        );
    }

    /**
     * Moderate multiple comments.
     */
    public function bulkUpdate(
        BulkModerateNewsCommentsRequest $request,
        BulkNewsCommentModerationService $service
    ): RedirectResponse {
        $data = $request->validated();

        $moderator = $request->user();

        if ($moderator === null) {
            abort(403);
        }

        $count = $service->moderate(
            array_map(
                'intval',
                $data['comment_ids']
            ),
            $data['status'],
            $moderator
        );

        $actions = [
            NewsComment::APPROVED => 'অনুমোদন',
            NewsComment::REJECTED => 'প্রত্যাখ্যান',
            NewsComment::HIDDEN => 'লুকানো',
        ];

        return back()->with(
            'success',
            sprintf(
                '%dটি মন্তব্য সফলভাবে %s করা হয়েছে।',
                $count,
                $actions[$data['status']]
            )
        );
    }
}
