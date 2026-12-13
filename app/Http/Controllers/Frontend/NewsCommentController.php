<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\StoreNewsCommentRequest;
use App\Models\NewsPost;
use App\Services\NewsComments\NewsCommentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class NewsCommentController extends Controller
{
    public function store(
        StoreNewsCommentRequest $request,
        NewsPost $newsPost,
        NewsCommentService $service
    ): JsonResponse|RedirectResponse {
        if (
            $newsPost->status !== 'published' ||
            (
                $newsPost->scheduled_at !== null &&
                Carbon::parse($newsPost->scheduled_at)->isFuture()
            )
        ) {
            throw ValidationException::withMessages([
                'news' => 'এই সংবাদে মন্তব্য করা যাচ্ছে না।',
            ]);
        }

        $service->submit(
            $newsPost,
            $request->validated()
        );

        $message = 'আপনার মন্তব্য গ্রহণ করা হয়েছে। অনুমোদনের পর প্রকাশিত হবে।';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
            ], 201);
        }

        return redirect()
            ->route('news.show', $newsPost->slug)
            ->withFragment('news-comments')
            ->with('comment_success', $message);
    }
}
