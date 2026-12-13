{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}

<rss version="2.0">

<channel>

<title>{{ $category->name }}</title>

<link>{{ url('/') }}</link>

<description>
{{ $seo->meta_description }}
</description>

<language>bn-BD</language>

<lastBuildDate>{{ now()->toRssString() }}</lastBuildDate>

@foreach($news as $item)

<item>

<title><![CDATA[
{{ $item->news_title }}
]]></title>

<link>{{ route('news.show',$item->slug) }}</link>

<guid>{{ route('news.show',$item->slug) }}</guid>

<description><![CDATA[
{!! \Illuminate\Support\Str::limit(strip_tags($item->news_description),300) !!}
]]></description>

<pubDate>
{{ $item->published_at->toRssString() }}
</pubDate>

</item>

@endforeach

</channel>

</rss>