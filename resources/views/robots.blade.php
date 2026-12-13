@if(!app()->isProduction())
User-agent: *
Disallow: /
@else
User-agent: *

Allow: /

Disallow: /admin
Disallow: /dashboard
Disallow: /login
Disallow: /register

Sitemap: {{ url('/sitemap.xml') }}
Sitemap: {{ url('/news-sitemap.xml') }}
@endif