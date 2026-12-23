{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($rows as $r)
    <url>
        <loc>{{ $r['url'] }}</loc>
@foreach ($r['alternates'] as $lang => $href)
        <xhtml:link rel="alternate" hreflang="{{ $lang }}" href="{{ $href }}"/>
@endforeach
        <lastmod>{{ $lastmod }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>{{ $r['page'] === 'home' ? '1.0' : '0.8' }}</priority>
    </url>
@endforeach
</urlset>
