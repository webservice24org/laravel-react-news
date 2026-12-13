<article>

    @include('frontend.news.article-header')

    {{-- Article metadata and sharing controls, directly below the headline --}}
    @include('frontend.news.meta-below-header')

    @include('frontend.news.article-image')

    @include('frontend.news.article-body')

    {{-- Guest Comments: immediately after article body --}}
    <div id="news-comments" class="mt-10 border-t border-gray-200 pt-6">
        @include('frontend.comments.index', [
            'newsPost' => $news,
            'comments' => $comments,
        ])
    </div>

    @include('frontend.news.article-ad')

</article>
