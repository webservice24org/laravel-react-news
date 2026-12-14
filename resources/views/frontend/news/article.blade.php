<article>
    @include('frontend.news.article-header')

    @if($frontendSettings->single_news_show_meta_below_header ?? true)
        @include('frontend.news.meta-below-header')
    @endif

    @include('frontend.news.article-image')
    @include('frontend.news.article-body')

    @if(($frontendSettings->single_news_show_author_card ?? false) && $news->author)
        <div class="mt-8">
            @include('frontend.components.author-card', [
                'author' => $news->author,
                'showArticles' => false,
            ])
        </div>
    @endif
</article>

@if($frontendSettings->single_news_show_previous_next ?? false)
    @include('frontend.news.previous-next')
@endif

@if($frontendSettings->single_news_show_related_news ?? false)
    @include('frontend.news.related-news')
@endif

@if($frontendSettings->single_news_show_guest_comments ?? true)
    <div id="news-comments" class="mt-10 border-t border-gray-200 pt-6">
        @include('frontend.comments.index', [
            'newsPost' => $news,
            'comments' => $comments,
        ])
    </div>
@endif

@include('frontend.news.article-ad')
