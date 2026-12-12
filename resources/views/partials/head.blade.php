<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

@include('components.seo-meta', [
    'title' => $title ?? null,
    'description' => $description ?? null,
    'canonical' => $canonical ?? null,
    'image' => $ogImage ?? $image ?? null,
    'type' => $ogType ?? 'website',
    'robots' => $robots ?? 'noindex, nofollow',
    'jsonLd' => $structuredData ?? null,
    'imageAlt' => $ogImageAlt ?? null,
])

<link rel="icon" href="{{ asset('assets/logos/favicon.png') }}" sizes="any">
<link rel="icon" href="{{ asset('assets/logos/favicon.png') }}" type="image/png">
<link rel="apple-touch-icon" href="{{ asset('assets/logos/favicon.png') }}">

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800|instrument-sans:400,500,600" rel="stylesheet" />

<link rel="stylesheet" href="{{ asset('assets/highlight/styles/github-dark.min.css') }}">

@vite(['resources/css/app.css', 'resources/js/app.js'])
