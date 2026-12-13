<?xml version="1.0" encoding="UTF-8"?>

<urlset
xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">

@foreach($news as $item)

<url>

<loc>

{{ route('news.show',$item->slug) }}

</loc>

<lastmod>

{{ optional($item->updated_at)->toAtomString() }}

</lastmod>

<changefreq>hourly</changefreq>

<priority>0.9</priority>

</url>

@endforeach

</urlset>