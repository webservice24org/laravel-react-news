<?xml version="1.0" encoding="UTF-8"?>

<urlset
xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">

@foreach($categories as $category)

<url>

<loc>

{{ route('category.show',$category->slug) }}

</loc>

<changefreq>daily</changefreq>

<priority>0.8</priority>

</url>

@endforeach

</urlset>