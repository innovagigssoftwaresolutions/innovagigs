<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @foreach ($pages as $page)
        <url>
            <loc>{{ $page['loc'] }}</loc>
            <changefreq>{{ $page['changefreq'] }}</changefreq>
            <priority>{{ $page['priority'] }}</priority>
        </url>
    @endforeach

    @foreach ($courses as $course)
        <url>
            <loc>{{ $course['loc'] }}</loc>
            @if (! empty($course['lastmod']))
                <lastmod>{{ $course['lastmod'] }}</lastmod>
            @endif
            <changefreq>{{ $course['changefreq'] }}</changefreq>
            <priority>{{ $course['priority'] }}</priority>
        </url>
    @endforeach
</urlset>
