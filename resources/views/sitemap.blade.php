<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
@foreach($urls as $url)
@foreach(\App\Support\Seo::LANGS as $lang)
    <url>
        <loc>{{ \App\Support\Seo::localized($url['loc'], $lang) }}</loc>
@foreach(\App\Support\Seo::LANGS as $code)
        <xhtml:link rel="alternate" hreflang="{{ $code }}" href="{{ \App\Support\Seo::localized($url['loc'], $code) }}"/>
@endforeach
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $url['loc'] }}"/>
@if(!empty($url['lastmod']))
        <lastmod>{{ $url['lastmod'] }}</lastmod>
@endif
        <changefreq>{{ $url['changefreq'] }}</changefreq>
        <priority>{{ $url['priority'] }}</priority>
@foreach($url['images'] ?? [] as $image)
        <image:image><image:loc>{{ $image }}</image:loc></image:image>
@endforeach
    </url>
@endforeach
@endforeach
</urlset>
