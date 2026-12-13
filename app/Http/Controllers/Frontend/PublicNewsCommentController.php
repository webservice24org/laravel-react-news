<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\NewsPost;
use App\Services\NewsComments\PublicNewsCommentService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;

class PublicNewsCommentController extends Controller
{
    public function index(
        NewsPost $newsPost,
        PublicNewsCommentService $comments
    ): View {
        abort_unless(
            $newsPost->status === 'published' &&
            (
                $newsPost->scheduled_at === null ||
                Carbon::parse($newsPost->scheduled_at)->lte(now())
            ),
            404
        );

        return view('frontend.comments.index', [
            'newsPost' => $newsPost,
            'comments' => $comments->paginate($newsPost),
        ]);
    }
}
