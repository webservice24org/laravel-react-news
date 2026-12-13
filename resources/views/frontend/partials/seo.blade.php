@php
    use Illuminate\Support\Str;

    $siteName = $seo?->site_name ?? config('app.name');

    /*
    |--------------------------------------------------------------------------
    | Defaults (Homepage)
    |--------------------------------------------------------------------------
    */

    $pageTitle = $seo?->meta_title ?: $siteName;

    $pageDescription = $seo?->meta_description ?: '';

    $pageKeywords = $seo?->meta_keywords ?: '';

    $pageImage = $seo?->og_image
        ? asset('storage/' . $seo->og_image)
        : asset('images/default-og.jpg');

    $pageUrl = url()->current();

    $pageType = 'website';


    /*
    |--------------------------------------------------------------------------
    | Single News
    |--------------------------------------------------------------------------
    */

    if (isset($news)) {

        $pageTitle = $news->meta_title ?: $news->news_title;

        $pageDescription = $news->meta_description
            ?: Str::limit(strip_tags($news->news_description), 160);

        $pageKeywords = $news->meta_keywords
            ?: $seo?->meta_keywords;

        $pageImage = $news->news_thumbnail
            ? asset('storage/' . $news->news_thumbnail)
            : $pageImage;

        $pageUrl = request()->fullUrl();

        $pageType = 'article';
    }


    /*
    |--------------------------------------------------------------------------
    | Category
    |--------------------------------------------------------------------------
    */

    if (isset($category)) {

        $pageTitle = $category->meta_title
            ?? "{$category->name} | {$siteName}";

        $pageDescription = $category->meta_description
            ?? "{$category->name} সম্পর্কিত সর্বশেষ সংবাদ";

        $pageKeywords = $category->meta_keywords
            ?? $seo?->meta_keywords;

        $pageImage = $category->image
            ? asset('storage/' . $category->image)
            : $pageImage;
    }


    /*
    |--------------------------------------------------------------------------
    | SubCategory
    |--------------------------------------------------------------------------
    */

    if (isset($subCategory)) {

        $pageTitle = $subCategory->meta_title
            ?? "{$subCategory->name} | {$siteName}";

        $pageDescription = $subCategory->meta_description
            ?? "{$subCategory->name} সম্পর্কিত সংবাদ";

        $pageKeywords = $subCategory->meta_keywords
            ?? $seo?->meta_keywords;
    }


    /*
    |--------------------------------------------------------------------------
    | Tag
    |--------------------------------------------------------------------------
    */

    if (isset($tag)) {

        $pageTitle = $tag->meta_title
            ?? "{$tag->name} | {$siteName}";

        $pageDescription = $tag->meta_description
            ?? "{$tag->name} সম্পর্কিত সংবাদ";

        $pageKeywords = $tag->meta_keywords
            ?? $seo?->meta_keywords;
    }


    /*
    |--------------------------------------------------------------------------
    | Author
    |--------------------------------------------------------------------------
    */

    if (isset($author)) {

        $pageTitle = "{$author->name} | {$siteName}";

        $pageDescription =
            $author->profile?->about
            ?: "{$author->name} এর প্রকাশিত সংবাদসমূহ";

        $pageKeywords = $seo?->meta_keywords;
    }


    /*
    |--------------------------------------------------------------------------
    | Static Page
    |--------------------------------------------------------------------------
    */

    if (isset($page)) {

        $pageTitle = $page->meta_title ?: $page->title;

        $pageDescription =
            $page->meta_description
            ?: Str::limit(strip_tags($page->description), 160);

        $pageKeywords =
            $page->meta_keywords
            ?: $seo?->meta_keywords;
    }


    if (isset($monthlyArchiveTitle)) {
        $pageTitle = "{$monthlyArchiveTitle} News | {$siteName}";
        $pageDescription = "Browse published news stories from {$monthlyArchiveTitle}.";
        $pageKeywords = $seo?->meta_keywords;
        $pageUrl = route('monthly-news.show', $monthlyArchiveSlug);
        $pageImage = isset($archive) && $archive->first()?->news_thumbnail
            ? asset('storage/' . $archive->first()->news_thumbnail)
            : $pageImage;
    }

    $homepageMetadata = null;
    $archiveMetadata = null;

    // The public homepage has one configured identity, independent of layout and request host.
    if (request()->routeIs('home')) {
        $pageUrl = \App\Domain\Homepage\HomepageCanonicalUrl::fromConfiguredUrl(config('app.url'));
        $homepageMetadata = \App\Domain\Homepage\HomepageMetadata::resolve([
            'site_name' => $seo?->site_name,
            'meta_title' => $seo?->meta_title,
            'meta_description' => $seo?->meta_description,
            'og_title' => $seo?->og_title ?? null,
            'og_description' => $seo?->og_description ?? null,
            'og_image' => $seo?->og_image,
            'twitter_title' => $seo?->twitter_title ?? null,
            'twitter_description' => $seo?->twitter_description ?? null,
            'twitter_image' => $seo?->twitter_image ?? null,
        ], config('app.name'), $pageUrl, is_file(public_path('images/default-og.jpg')));
        $siteName = $homepageMetadata['siteName'];
        $pageTitle = $homepageMetadata['title'];
        $pageDescription = $homepageMetadata['description'];
    }

    $robots = $seo?->index_site
        ? 'index, follow'
        : 'noindex, nofollow';

    // Only the historical route consumes the already resolved public edition projection.
    if (request()->routeIs('magazine.editions.show')) {
        $archiveMetadata = \App\Domain\Magazine\MagazineArchiveMetadata::resolve(
            ($magazineSource ?? null) === 'historical' ? ($magazine ?? null) : null,
            request()->route('editionKey'), config('app.url'), $seo?->site_name, config('app.name'), (bool) $seo?->index_site
        );
        $pageUrl = $archiveMetadata['canonical'];
        $robots = $archiveMetadata['robots'];
        $siteName = $archiveMetadata['siteName'];
        $pageTitle = $archiveMetadata['title'];
        $pageDescription = $archiveMetadata['description'];
        $pageKeywords = '';
        $homepageMetadata = $archiveMetadata;
    }


@endphp

<title>{{ $pageTitle }}</title>

<meta name="description" content="{{ $pageDescription }}">
<meta name="keywords" content="{{ $pageKeywords }}">
<meta name="robots" content="{{ $robots }}">

@if($pageUrl !== null)
<link rel="canonical" href="{{ $pageUrl }}">
@endif

{{-- Google Verification --}}
@if(!empty($seo?->google_verification_code))
<meta
    name="google-site-verification"
    content="{{ $seo->google_verification_code }}"
>
@endif

{{-- Bing Verification --}}
@if(!empty($seo?->bing_verification_code))
<meta
    name="msvalidate.01"
    content="{{ $seo->bing_verification_code }}"
>
@endif

{{-- Open Graph --}}

<meta property="og:type" content="{{ $pageType }}">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:title" content="{{ $homepageMetadata['ogTitle'] ?? $pageTitle }}">
<meta property="og:description" content="{{ $homepageMetadata['ogDescription'] ?? $pageDescription }}">
@if($pageUrl !== null)
<meta property="og:url" content="{{ $pageUrl }}">
@endif
@if(isset($homepageMetadata))
    @if($homepageMetadata['ogImage'] !== null)
        <meta property="og:image" content="{{ $homepageMetadata['ogImage'] }}">
    @endif
@else
<meta property="og:image" content="{{ $pageImage }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:type" content="image/webp">
@endif

{{-- Twitter --}}

<meta name="twitter:card" content="{{ isset($homepageMetadata) && $homepageMetadata['twitterImage'] === null ? 'summary' : 'summary_large_image' }}">
<meta name="twitter:title" content="{{ $homepageMetadata['twitterTitle'] ?? $pageTitle }}">
<meta name="twitter:description" content="{{ $homepageMetadata['twitterDescription'] ?? $pageDescription }}">
@if(isset($homepageMetadata))
    @if($homepageMetadata['twitterImage'] !== null)
        <meta name="twitter:image" content="{{ $homepageMetadata['twitterImage'] }}">
    @endif
    @if($homepageMetadata['jsonLd'] !== null)
        <script type="application/ld+json" data-homepage-structured-data>{!! $homepageMetadata['jsonLd'] !!}</script>
    @endif
    @if(($archiveMetadata['archiveJsonLd'] ?? null) !== null)
        <script type="application/ld+json" data-magazine-archive-structured-data>{!! $archiveMetadata['archiveJsonLd'] !!}</script>
    @endif
@else
<meta name="twitter:image" content="{{ $pageImage }}">
@endif

@if(isset($page))

    <title>{{ $page->meta_title ?: $page->title }}</title>

    <meta
        name="description"
        content="{{ $page->meta_description }}"
    >

    <meta
        property="og:title"
        content="{{ $page->meta_title ?: $page->title }}"
    >

@endif

@if(isset($news))

<meta
    property="article:published_time"
    content="{{ optional($news->published_at)->toIso8601String() }}"
>

<meta
    property="article:modified_time"
    content="{{ optional($news->updated_at)->toIso8601String() }}"
>

@if($news->author)

<meta
    property="article:author"
    content="{{ $news->author->name }}"
>

@endif

@endif