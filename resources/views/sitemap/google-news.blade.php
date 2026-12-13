<?xml version="1.0" encoding="UTF-8"?>

<urlset
xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">

@foreach($news as $item)

<url>

    <loc>
        {{ route('news.show', $item->slug) }}
    </loc>

    <news:news>

        <news:publication>

            <news:name>
                {{ $seo?->site_name ?? config('app.name') }}
            </news:name>

            <news:language>
                bn
            </news:language>

        </news:publication>

        <news:publication_date>
            {{ $item->published_at->toAtomString() }}
        </news:publication_date>

        <news:title><![CDATA[
{{ $item->news_title }}
        ]]></news:title>

        @if(!empty($item->meta_keywords))

        <news:keywords>
            {{ $item->meta_keywords }}
        </news:keywords>

        @endif

    </news:news>

</url>

@endforeach

</urlset>