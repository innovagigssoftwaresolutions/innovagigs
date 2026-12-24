<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
    {{-- livechat --}}
    <script id="chatway" async="true" src="https://cdn.chatway.app/widget.js?id=30ZJeOTVfJQJ"></script>
</head>

<body class="min-h-screen bg-white antialiased">
    <x-preloader.fullscreen />
    <x-preloader.topbar />

    {{-- Creator sidebar (independent from the learner sidebar) --}}
    <flux:sidebar sticky stashable class="border-e border-zinc-200 bg-zinc-50">
        <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

        <a href="{{ route('creator.dashboard') }}" class="me-5 flex items-center gap-2.5 rtl:space-x-reverse"
            wire:navigate>
            <img src="{{ asset('assets/logos/favicon.png') }}" alt="" class="w-8 h-8 object-contain">
            <span>
                <span class="block font-extrabold tracking-tight text-[16px] leading-tight"
                    style="color: var(--ig-ink);">Crescias</span>
                <span class="block text-[10.5px] font-extrabold tracking-[0.14em]"
                    style="color: var(--ig-learn);">CREATOR</span>
            </span>
        </a>

        <flux:navlist variant="outline">
            <flux:navlist.group :heading="__('Creator')" class="grid">
                <flux:navlist.item icon="home" :href="route('creator.dashboard')"
                    :current="request()->routeIs('creator.dashboard')" wire:navigate>{{ __('Dashboard') }}
                </flux:navlist.item>
            </flux:navlist.group>

            <flux:navlist.group :heading="__('Teaching')" class="grid">
                <flux:navlist.item icon="book-open" :href="route('creator.courses.index')"
                    :current="request()->routeIs('creator.courses.index', 'creator.courses.edit')" wire:navigate>
                    {{ __('Courses') }}</flux:navlist.item>
                <flux:navlist.item icon="plus-circle" :href="route('creator.courses.create')"
                    :current="request()->routeIs('creator.courses.create')" wire:navigate>{{ __('Create Course') }}
                </flux:navlist.item>
                <flux:navlist.item icon="star" :href="route('creator.reviews')"
                    :current="request()->routeIs('creator.reviews')" wire:navigate>{{ __('Reviews') }}
                </flux:navlist.item>
            </flux:navlist.group>

            <flux:navlist.group :heading="__('Business')" class="grid">
                <flux:navlist.item icon="banknotes" :href="route('creator.income')"
                    :current="request()->routeIs('creator.income')" wire:navigate>{{ __('Income') }}
                </flux:navlist.item>
                <flux:navlist.item icon="identification" :href="route('creator.kyc')"
                    :current="request()->routeIs('creator.kyc')" wire:navigate>{{ __('KYC & Payouts') }}
                </flux:navlist.item>
                <flux:navlist.item icon="arrow-up-tray" :href="route('creator.withdrawals')"
                    :current="request()->routeIs('creator.withdrawals')" wire:navigate>{{ __('Withdrawals') }}
                </flux:navlist.item>
                <flux:navlist.item icon="shopping-bag" :href="route('creator.purchases')"
                    :current="request()->routeIs('creator.purchases')" wire:navigate>{{ __('Purchases') }}
                </flux:navlist.item>
            </flux:navlist.group>

            <flux:navlist.group :heading="__('Resources')" class="grid">
                <flux:navlist.item icon="map" :href="route('creator.guide')"
                    :current="request()->routeIs('creator.guide')" wire:navigate>{{ __('Creator Guide') }}
                </flux:navlist.item>
            </flux:navlist.group>

            <flux:navlist.group :heading="__('Account')" class="grid">
                <flux:navlist.item icon="user" :href="route('creator.profile')"
                    :current="request()->routeIs('creator.profile')" wire:navigate>{{ __('Profile') }}
                </flux:navlist.item>
                <flux:navlist.item icon="shield-check" :href="route('creator.security')"
                    :current="request()->routeIs('creator.security')" wire:navigate>{{ __('Security') }}
                </flux:navlist.item>
            </flux:navlist.group>
        </flux:navlist>

        <flux:spacer />

        <!-- Desktop creator menu -->
        <flux:dropdown class="hidden lg:block" position="bottom" align="start">
            <button
                type="button"
                class="inline-flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm font-medium text-zinc-700 transition hover:bg-zinc-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 dark:text-zinc-200 dark:hover:bg-zinc-800"
                aria-label="{{ __('Account settings menu') }}"
                data-test="creator-menu-button"
            >
                <x-settings-gear-icon />
                <span class="max-w-[10rem] truncate">{{ auth()->user()->name }}</span>
                <svg class="h-4 w-4 text-zinc-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/>
                </svg>
            </button>

            <flux:menu class="w-[220px]">
                <flux:menu.radio.group>
                    <div class="p-0 text-sm font-normal">
                        <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                            <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                <span
                                    class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black">
                                    {{ auth()->user()->initials() }}
                                </span>
                            </span>
                            <div class="grid flex-1 text-start text-sm leading-tight">
                                <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                            </div>
                        </div>
                    </div>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <flux:menu.radio.group>
                    <flux:menu.item :href="route('creator.profile')" icon="user" wire:navigate>
                        {{ __('Creator Profile') }}</flux:menu.item>
                    <flux:menu.item :href="route('creator.security')" icon="shield-check" wire:navigate>
                        {{ __('Security') }}</flux:menu.item>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <form method="POST" action="{{ route('creator.logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full"
                        data-test="creator-logout-button">
                        {{ __('Log Out') }}
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </flux:sidebar>

    <!-- Mobile creator bar -->
    <flux:header class="lg:hidden">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

        <a href="{{ route('creator.dashboard') }}" class="flex items-center gap-2">
            <img src="{{ asset('assets/logos/favicon.png') }}" alt="" class="w-7 h-7 object-contain">
            <span class="font-extrabold tracking-tight text-[15px]">Crescias <span
                    style="color: var(--ig-learn);">Creator</span></span>
        </a>

        <flux:spacer />

        <flux:dropdown position="top" align="end">
            <button
                type="button"
                class="inline-flex h-10 w-10 items-center justify-center rounded-full text-zinc-600 transition hover:bg-zinc-100 hover:text-zinc-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                aria-label="{{ __('Account settings menu') }}"
                data-test="creator-menu-button-mobile"
            >
                <x-settings-gear-icon />
            </button>

            <flux:menu>
                <flux:menu.radio.group>
                    <div class="p-0 text-sm font-normal">
                        <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                            <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                <span
                                    class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black">
                                    {{ auth()->user()->initials() }}
                                </span>
                            </span>
                            <div class="grid flex-1 text-start text-sm leading-tight">
                                <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                            </div>
                        </div>
                    </div>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <flux:menu.radio.group>
                    <flux:menu.item :href="route('creator.profile')" icon="user" wire:navigate>
                        {{ __('Creator Profile') }}</flux:menu.item>
                    <flux:menu.item :href="route('creator.security')" icon="shield-check" wire:navigate>
                        {{ __('Security') }}</flux:menu.item>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <form method="POST" action="{{ route('creator.logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full"
                        data-test="creator-logout-button">
                        {{ __('Log Out') }}
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </flux:header>

    {{-- flux:main is required: Flux's CSS grid (`*:has(>[data-flux-main])`)
            only activates the sidebar/main layout when a direct [data-flux-main]
            child exists. Without it the sidebar renders as a stacked block above
            the content (huge top whitespace) instead of docked left. --}}
    <flux:main>
        <div class="px-4 pt-4 sm:px-6">
            @livewire('auth.verify-email-banner')
        </div>
        {{ $slot }}
    </flux:main>

    {{-- First-run walkthrough; skippable and restartable from the dashboard. --}}
    @livewire('creator.tour')

    @fluxScripts
    @include('partials.script')
</body>

</html>
