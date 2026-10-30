<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen antialiased" style="background: var(--ig-page); color: var(--ig-ink);">
        <x-preloader.fullscreen />
        <x-preloader.topbar />

        {{-- Simplified public header --}}
        <header class="border-b" style="border-color: var(--ig-line); background: var(--ig-surface);">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 flex items-center justify-between" style="min-height: 60px;">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5" aria-label="Innovagigs home">
                    <img src="{{ asset('assets/logos/favicon.png') }}" alt="" class="w-7 h-7 object-contain">
                    <span class="font-extrabold tracking-tight text-[16px]" style="color: var(--ig-ink);">Innovagigs</span>
                </a>
                <nav class="flex items-center gap-1 text-[13.5px] font-semibold" aria-label="Auth">
                    <a href="{{ route('courses') }}" class="px-3 py-2 rounded-lg hover:underline">Courses</a>
                    @if (request()->routeIs('register'))
                        <a href="{{ route('login') }}" class="px-3 py-2 rounded-lg hover:underline">Sign in</a>
                    @elseif (request()->routeIs('login'))
                        <a href="{{ route('register') }}" class="px-3 py-2 rounded-lg hover:underline">Create account</a>
                    @endif
                </nav>
            </div>
        </header>

        <main class="ig-no-overflow px-4 py-8 sm:py-12">
            <div class="w-full max-w-md mx-auto">
                <div class="ig-card p-6 sm:p-8">
                    {{ $slot }}
                </div>
                <p class="ig-meta text-center text-[12.5px] mt-6">
                    © {{ date('Y') }} {{ config('app.name', 'Innovagigs') }}
                    ·
                    <a href="{{ route('terms') }}" class="hover:underline">Terms</a>
                    ·
                    <a href="{{ route('privacy') }}" class="hover:underline">Privacy</a>
                    ·
                    <a href="{{ route('faq') }}" class="hover:underline">FAQ</a>
                </p>
            </div>
        </main>

        @fluxScripts
    </body>
</html>
