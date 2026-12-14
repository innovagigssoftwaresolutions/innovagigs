@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'ogImage' => null,
    'ogType' => 'website',
    'ogImageAlt' => null,
    'structuredData' => null,
    'robots' => 'index, follow',
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', [
        'description' => $description ?? null,
        'canonical' => $canonical ?? null,
        'ogImage' => $ogImage ?? null,
        'ogType' => $ogType ?? 'website',
        'ogImageAlt' => $ogImageAlt ?? null,
        'robots' => $robots ?? 'index, follow',
        'structuredData' => $structuredData ?? null,
    ])
    {{-- livechat --}}
    <script id="chatway" async="true" src="https://cdn.chatway.app/widget.js?id=30ZJeOTVfJQJ"></script>
</head>
<body class="min-h-screen antialiased" style="background: var(--ig-page); color: var(--ig-ink);">
    <x-preloader.fullscreen />
    <x-preloader.topbar />

    {{-- Public navbar --}}
    <header class="sticky top-0 z-50 border-b" style="background: var(--ig-surface); border-color: var(--ig-line);" x-data="{ open: false }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <div class="flex items-center justify-between gap-4" style="min-height: 64px;">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0" aria-label="Crescias home">
                    <img src="{{ asset('assets/logos/favicon.png') }}" alt="" class="w-8 h-8 object-contain">
                    <span class="font-extrabold tracking-tight text-[17px]" style="color: var(--ig-ink);">Crescias</span>
                </a>

                <nav class="hidden lg:flex items-center gap-1 text-[14px] font-semibold" aria-label="Primary">
                    <a href="{{ route('courses') }}" class="px-3 py-2 rounded-lg hover:underline {{ request()->routeIs('courses') ? 'underline' : '' }}">Courses</a>
                    <a href="{{ route('why') }}" class="px-3 py-2 rounded-lg hover:underline {{ request()->routeIs('why') ? 'underline' : '' }}">Why Choose Us</a>
                    <a href="{{ route('faq') }}" class="px-3 py-2 rounded-lg hover:underline {{ request()->routeIs('faq') ? 'underline' : '' }}">FAQ</a>
                    <a href="{{ route('educator') }}" class="px-3 py-2 rounded-lg hover:underline {{ request()->routeIs('educator') ? 'underline' : '' }}">Become an Educator</a>
                    <a href="{{ route('creator.login') }}" class="px-3 py-2 rounded-lg hover:underline {{ request()->routeIs('creator.login') ? 'underline' : '' }}">Educator Login</a>
                    <a href="{{ route('organisations') }}" class="px-3 py-2 rounded-lg hover:underline {{ request()->routeIs('organisations') ? 'underline' : '' }}">For Organisations</a>
                </nav>

                <div class="hidden lg:flex items-center gap-2.5 shrink-0">
                    @auth
                        <a href="{{ route('dashboard') }}" class="ig-btn ig-btn-primary" style="min-height: 42px; padding: 8px 18px; font-size: 13.5px;">My Learning</a>
                    @else
                        <a href="{{ route('login') }}" class="ig-btn ig-btn-ghost" style="min-height: 42px; padding: 8px 18px; font-size: 13.5px;">Login</a>
                        <a href="{{ route('register') }}" class="ig-btn ig-btn-primary" style="min-height: 42px; padding: 8px 18px; font-size: 13.5px;">Get Started</a>
                    @endauth
                </div>

                <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-label="Toggle menu"
                    class="hide-on-desktop ig-btn ig-btn-ghost shrink-0" style="min-height: 42px; padding: 8px 12px;">
                    <span x-show="!open">☰</span><span x-show="open" x-cloak>✕</span>
                </button>
            </div>
        </div>

        <div x-show="open" x-cloak class="lg:hidden border-t px-4 py-3 space-y-1" style="border-color: var(--ig-line); background: var(--ig-surface);">
            <a href="{{ route('courses') }}" class="block px-3 py-2.5 rounded-xl font-semibold text-[14.5px]">Courses</a>
            <a href="{{ route('why') }}" class="block px-3 py-2.5 rounded-xl font-semibold text-[14.5px]">Why Choose Us</a>
            <a href="{{ route('faq') }}" class="block px-3 py-2.5 rounded-xl font-semibold text-[14.5px]">FAQ</a>
            <a href="{{ route('educator') }}" class="block px-3 py-2.5 rounded-xl font-semibold text-[14.5px]">Become an Educator</a>
            <a href="{{ route('creator.login') }}" class="block px-3 py-2.5 rounded-xl font-semibold text-[14.5px]">Educator Login</a>
            <a href="{{ route('organisations') }}" class="block px-3 py-2.5 rounded-xl font-semibold text-[14.5px]">For Organisations</a>
            <div class="flex gap-2 pt-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="ig-btn ig-btn-primary ig-btn-block">My Learning</a>
                @else
                    <a href="{{ route('login') }}" class="ig-btn ig-btn-ghost flex-1">Login</a>
                    <a href="{{ route('register') }}" class="ig-btn ig-btn-primary flex-1">Get Started</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="ig-no-overflow">{{ $slot }}</main>

    {{-- Public footer --}}
    <footer class="mt-16 border-t" style="border-color: var(--ig-line); background: var(--ig-surface);">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-12 grid gap-10 md:grid-cols-[1.4fr_1fr_1fr_1fr]">
            <div>
                <div class="flex items-center gap-2.5">
                    <img src="{{ asset('assets/logos/favicon.png') }}" alt="" class="w-8 h-8 object-contain">
                    <span class="font-extrabold tracking-tight text-[17px]" style="color: var(--ig-ink);">Crescias</span>
                </div>
                <p class="ig-meta mt-3 text-[13.5px] leading-relaxed max-w-xs">
                    Practical courses from educators and learning organisations. Learn at your own pace, track progress, earn certificates.
                </p>
            </div>
            <nav aria-label="Learn">
                <p class="ig-rail-title mb-3">Learn</p>
                <ul class="space-y-0.5 md:space-y-2.5 text-[14px] font-semibold">
                    <li><a href="{{ route('courses') }}" class="inline-flex items-center min-h-[40px] md:min-h-0 hover:underline">Courses</a></li>
                    <li><a href="{{ route('why') }}" class="inline-flex items-center min-h-[40px] md:min-h-0 hover:underline">Why Choose Us</a></li>
                    <li><a href="{{ route('faq') }}" class="inline-flex items-center min-h-[40px] md:min-h-0 hover:underline">FAQ</a></li>
                    <li><a href="{{ route('contact') }}" class="inline-flex items-center min-h-[40px] md:min-h-0 hover:underline">Contact &amp; Support</a></li>
                </ul>
            </nav>
            <nav aria-label="Teach">
                <p class="ig-rail-title mb-3">Teach</p>
                <ul class="space-y-0.5 md:space-y-2.5 text-[14px] font-semibold">
                    <li><a href="{{ route('educator') }}" class="inline-flex items-center min-h-[40px] md:min-h-0 hover:underline">Become an Educator</a></li>
                    <li><a href="{{ route('creator.login') }}" class="inline-flex items-center min-h-[40px] md:min-h-0 hover:underline">Educator Login</a></li>
                    <li><a href="{{ route('organisations') }}" class="inline-flex items-center min-h-[40px] md:min-h-0 hover:underline">For Organisations</a></li>
                </ul>
            </nav>
            <nav aria-label="Legal">
                <p class="ig-rail-title mb-3">Legal</p>
                <ul class="space-y-0.5 md:space-y-2.5 text-[14px] font-semibold">
                    <li><a href="{{ route('terms') }}" class="inline-flex items-center min-h-[40px] md:min-h-0 hover:underline">Terms</a></li>
                    <li><a href="{{ route('privacy') }}" class="inline-flex items-center min-h-[40px] md:min-h-0 hover:underline">Privacy</a></li>
                </ul>
            </nav>
        </div>
        <div class="border-t" style="border-color: var(--ig-line);">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-5 flex flex-wrap items-center justify-between gap-2">
                <p class="ig-meta text-[12.5px]">© {{ date('Y') }} {{ config('crescias.site_name', config('app.name', 'Crescias')) }}. All rights reserved.</p>
                <div class="flex flex-wrap items-center gap-3">
                    <a href="https://crescias.com" class="ig-meta font-semibold hover:underline text-[12.5px]">crescias.com</a>
                    <span aria-hidden="true" class="ig-meta text-[12.5px]">·</span>
                    <a href="{{ config('crescias.social.x', 'https://x.com/crescias') }}" target="_blank" rel="noopener noreferrer" class="ig-meta font-semibold hover:underline text-[12.5px]">X</a>
                    <a href="{{ config('crescias.social.linkedin', 'https://www.linkedin.com/company/crescias') }}" target="_blank" rel="noopener noreferrer" class="ig-meta font-semibold hover:underline text-[12.5px]">LinkedIn</a>
                    <a href="{{ config('crescias.social.instagram', 'https://www.instagram.com/crescias') }}" target="_blank" rel="noopener noreferrer" class="ig-meta font-semibold hover:underline text-[12.5px]">Instagram</a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="ig-meta font-bold hover:underline text-[12.5px]">Go to My Learning →</a>
                    @endauth
                </div>
            </div>
        </div>
    </footer>

    @fluxScripts
    @include('partials.script')
</body>
</html>
