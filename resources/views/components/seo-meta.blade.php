@php
    use App\Support\Seo;
    use Illuminate\Support\Str;

    $title = $title ?? null;
    $description = $description ?? null;
    $canonical = $canonical ?? null;
    $image = $image ?? null;
    $type = $type ?? 'website';
    $robots = $robots ?? 'noindex, nofollow';
    $jsonLd = $jsonLd ?? null;
    $imageAlt = $imageAlt ?? null;

    $siteName = Seo::siteName();
    $pageTitle = trim((string) ($title ?: config('crescias.default_title', $siteName)));

    // Homepage and brand titles already contain "Crescias". Other pages get
    // a single, predictable brand suffix.
    $fullTitle = Str::contains(Str::lower($pageTitle), Str::lower($siteName))
        ? $pageTitle
        : $pageTitle.' | '.$siteName;

    $metaDescription = Seo::description($description ?? null, 160);
    $canonicalUrl = $canonical ?: Seo::url(request()->path() === '/' ? '' : request()->path());
    $shareImage = Seo::image($image);
    $shareAlt = $imageAlt ?: $pageTitle;
@endphp

<title>{{ $fullTitle }}</title>

<meta name="description" content="{{ $metaDescription }}">
<link rel="canonical" href="{{ $canonicalUrl }}">
<meta name="robots" content="{{ $robots }}">

{{-- Open Graph --}}
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:title" content="{{ $fullTitle }}">
<meta property="og:description" content="{{ $metaDescription }}">
<meta property="og:url" content="{{ $canonicalUrl }}">
<meta property="og:type" content="{{ $type }}">
<meta property="og:image" content="{{ $shareImage }}">
<meta property="og:image:alt" content="{{ $shareAlt }}">

{{-- X / Twitter --}}
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $fullTitle }}">
<meta name="twitter:description" content="{{ $metaDescription }}">
<meta name="twitter:image" content="{{ $shareImage }}">
<meta name="twitter:image:alt" content="{{ $shareAlt }}">

@if (! empty($jsonLd))
    <script type="application/ld+json">
        {!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
    </script>
@endif
