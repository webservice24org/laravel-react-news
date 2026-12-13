<div class="prose prose-lg max-w-none article-details mt-8">

    {!! $news->news_description !!}
    
@include('frontend.components.tag-list', [
    'tags' => $news->tags
])
</div>
