<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-white antialiased">
    <x-preloader.fullscreen />
    <x-preloader.topbar />
    <flux:header container class="bg-zinc-50 border-b border-zinc-200">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

        <flux:brand href="{{ route('home') }}" logo="{{ asset('assets/logos/favicon.png') }}"
            name="{{ config('app.name') }}" />

        <flux:navbar class="-mb-px max-lg:hidden">
            <flux:navbar.item icon="home" href="{{ route('dashboard') }}" :current="request()->routeIs('dashboard')">
                Home
            </flux:navbar.item>
            {{-- "HELP ?" // it contains all our socail links and FAQ --}}
            <flux:navbar.item icon="calendar" href="{{ route('my-courses') }}"
                :current="request()->routeIs('my-courses')">My Courses</flux:navbar.item>
            <flux:navbar.item icon="magnifying-glass" href="{{ route('courses') }}"
                :current="request()->routeIs('courses')">Explore</flux:navbar.item>
            <flux:navbar.item icon="document-text" href="{{ route('get-certificates') }}" :current="request()->routeIs('get-certificates')">Certificates</flux:navbar.item>

            <flux:separator vertical variant="subtle" class="my-2" />

            <flux:dropdown class="max-lg:hidden">
                <flux:navbar.item icon:trailing="chevron-down">Explore courses</flux:navbar.item>
                @php
                $courses = \Illuminate\Support\Facades\Cache::remember('nav:courses', 3600, fn () => \App\Models\Course::visible()->orderByDesc('created_at')->limit(5)->get(['id', 'name', 'slug']));
                @endphp
                <flux:navmenu>
                    @foreach ($courses as $course)
                    <flux:navmenu.item href="{{ route('course.show', $course->slug) }}">{{ $course->name }}
                    </flux:navmenu.item>
                    @endforeach
                    <hr>
                    <flux:navmenu.item href="{{ route('courses') }}" icon="arrow-right">View All Courses
                    </flux:navmenu.item>
                </flux:navmenu>
            </flux:dropdown>
            <flux:navbar.item href="mailto:{{ config('mail.from.address') }}">Help ?</flux:navbar.item>
        </flux:navbar>

        <flux:spacer />

        <flux:navbar class="me-4">
            {{--
            <flux:navbar.item icon="magnifying-glass" href="#" label="Search" /> --}}
            <flux:navbar.item class="max-lg:hidden" icon="cog-6-tooth" :href="route('profile.edit')" wire:navigate
                label="Settings" :current="request()->routeIs('profile.edit')" />
            {{--
            <flux:navbar.item class="max-lg:hidden" icon="information-circle" href="#" label="Help" /> --}}
        </flux:navbar>

        <flux:dropdown position="top" align="start">
            <flux:profile avatar="https://fluxui.dev/img/demo/user.png" />

            <flux:menu>
                <flux:menu.radio.group>
                    <flux:menu.item icon="at-symbol" class="text-inherit">{{ auth()->user()->email }}</flux:menu.item>
                    <flux:menu.item icon="user" class="">{{ auth()->user()->name }}</flux:menu.item>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full"
                        data-test="logout-button">
                        {{ __('Log Out') }}
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </flux:header>

    <flux:sidebar sticky collapsible="mobile"
        class="lg:hidden bg-zinc-50 border-r border-zinc-200">
        <flux:sidebar.header>
            <flux:sidebar.brand href="{{ route('home') }}" logo="{{ asset('assets/logos/favicon.png') }}"
                logo:dark="{{ asset('assets/logos/favicon.png') }}" name="{{ config('app.name') }}" />

            <flux:sidebar.collapse
                class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
        </flux:sidebar.header>

        <flux:sidebar.nav>
            <flux:sidebar.item icon="home" href="{{ route('dashboard') }}" :current="request()->routeIs('dashboard')">
                Home</flux:sidebar.item>
            <flux:sidebar.item icon="calendar" href="{{ route('my-courses') }}"
                :current="request()->routeIs('my-courses')">My Courses</flux:sidebar.item>
            <flux:sidebar.item icon="magnifying-glass" href="{{ route('courses') }}"
                :current="request()->routeIs('courses')">Explore</flux:sidebar.item>
            <flux:sidebar.item icon="document-text" href="{{ route('get-certificates') }}" :current="request()->routeIs('get-certificates')">Certificates</flux:sidebar.item>

            <flux:sidebar.group expandable heading="Explore courses" class="grid">
                @php
                $courses = \Illuminate\Support\Facades\Cache::remember('nav:courses', 3600, fn () => \App\Models\Course::visible()->orderByDesc('created_at')->limit(5)->get(['id', 'name', 'slug']));
                @endphp
                @foreach ($courses as $course)
                <flux:sidebar.item href="{{ route('course.show', $course->slug) }}">{{ $course->name }}
                </flux:sidebar.item>
                @endforeach
                <hr>
                <flux:sidebar.item href="{{ route('courses') }}" icon="arrow-right">View All Courses</flux:sidebar.item>

            </flux:sidebar.group>
        </flux:sidebar.nav>

        <flux:sidebar.spacer />

        <flux:sidebar.nav>
            <flux:sidebar.item icon="cog-6-tooth" :href="route('profile.edit')" wire:navigate
                :current="request()->routeIs('profile.edit')">Settings
            </flux:sidebar.item>
            <flux:sidebar.item icon="information-circle" href="mailto:{{ config('mail.from.address') }}">Help ?</flux:sidebar.item>
        </flux:sidebar.nav>
    </flux:sidebar>

    @auth
        <div class="px-4 pt-4 sm:px-6">
            @livewire('auth.verify-email-banner')
        </div>
    @endauth

    {{ $slot }}


    <script src="{{ asset('assets/highlight/highlight.min.js') }}"></script>

    <!-- Load languages you need -->
    <script src="{{ asset('assets/highlight/languages/php.min.js') }}"></script>
    <script src="{{ asset('assets/highlight/languages/javascript.min.js') }}"></script>
    <script src="{{ asset('assets/highlight/languages/css.min.js') }}"></script>
    <script src="{{ asset('assets/highlight/languages/xml.min.js') }}"></script>
    <script>
        function highlightAll() {
        if (typeof hljs === 'undefined') return;

        document.querySelectorAll('pre code').forEach((el) => {
            hljs.highlightElement(el);
        });
    }

    document.addEventListener('DOMContentLoaded', highlightAll);
    document.addEventListener('livewire:load', highlightAll);
    document.addEventListener('livewire:navigated', highlightAll);
    </script>



    @fluxScripts
    @include('partials.script')
</body>

</html>