<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white antialiased">
        <x-preloader.fullscreen />
        <x-preloader.topbar />

        {{-- Admin sidebar (independent workspace — never reuses the creator layout) --}}
        <flux:sidebar sticky stashable class="border-e border-zinc-200 bg-zinc-50">
            <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

            <a href="{{ route('admin.dashboard') }}" class="me-5 flex items-center gap-2.5 rtl:space-x-reverse" wire:navigate>
                <img src="{{ asset('assets/logos/favicon.png') }}" alt="" class="w-8 h-8 object-contain">
                <span>
                    <span class="block font-extrabold tracking-tight text-[16px] leading-tight" style="color: var(--ig-ink);">Crescias</span>
                    <span class="block text-[10.5px] font-extrabold tracking-[0.14em]" style="color: var(--ig-learn);">ADMIN</span>
                </span>
            </a>

            <flux:navlist variant="outline">
                <flux:navlist.group :heading="__('Admin')" class="grid">
                    <flux:navlist.item icon="home" :href="route('admin.dashboard')" :current="request()->routeIs('admin.dashboard')" wire:navigate>{{ __('Dashboard') }}</flux:navlist.item>
                </flux:navlist.group>

                <flux:navlist.group :heading="__('Users')" class="grid">
                    <flux:navlist.item icon="users" :href="route('admin.users.index')" :current="request()->routeIs('admin.users.*')" wire:navigate>{{ __('Customers') }}</flux:navlist.item>
                    <flux:navlist.item icon="academic-cap" :href="route('admin.creators.index')" :current="request()->routeIs('admin.creators.*')" wire:navigate>{{ __('Creators') }}</flux:navlist.item>
                    @if (auth()->user()?->isPrimaryAdmin())
                        <flux:navlist.item icon="identification" :href="route('admin.kyc.index')" :current="request()->routeIs('admin.kyc.*')" wire:navigate>{{ __('KYC & Payouts') }}</flux:navlist.item>
                        <flux:navlist.item icon="banknotes" :href="route('admin.withdrawals.index')" :current="request()->routeIs('admin.withdrawals.*')" wire:navigate>{{ __('Withdrawals') }}</flux:navlist.item>
                    @endif
                    <flux:navlist.item icon="shield-check" :href="route('admin.administrators.index')" :current="request()->routeIs('admin.administrators.*')" wire:navigate>{{ __('Administrators') }}</flux:navlist.item>
                </flux:navlist.group>

                <flux:navlist.group :heading="__('Learning')" class="grid">
                    <flux:navlist.item icon="book-open" :href="route('admin.courses.index')" :current="request()->routeIs('admin.courses.*')" wire:navigate>{{ __('Courses & Content') }}</flux:navlist.item>
                    <flux:navlist.item icon="inbox" :href="route('admin.courses.index', ['status' => 'pending_review'])" :current="request()->fullUrlIs(route('admin.courses.index', ['status' => 'pending_review']))" wire:navigate>{{ __('Review Queue') }}</flux:navlist.item>
                    <flux:navlist.item icon="star" :href="route('admin.reviews.index')" :current="request()->routeIs('admin.reviews.*')" wire:navigate>{{ __('Reviews') }}</flux:navlist.item>
                    <flux:navlist.item icon="inbox" :href="route('admin.educator-applications.index')" :current="request()->routeIs('admin.educator-applications.*')" wire:navigate>{{ __('Applications') }}</flux:navlist.item>
                </flux:navlist.group>

                <flux:navlist.group :heading="__('Commerce')" class="grid">
                    <flux:navlist.item icon="shopping-bag" :href="route('admin.purchases.index')" :current="request()->routeIs('admin.purchases.*')" wire:navigate>{{ __('Purchases') }}</flux:navlist.item>
                </flux:navlist.group>

                <flux:navlist.group :heading="__('Communication')" class="grid">
                    <flux:navlist.item icon="envelope" :href="route('admin.campaigns.index')" :current="request()->routeIs('admin.campaigns.*')" wire:navigate>{{ __('Email Campaigns') }}</flux:navlist.item>
                </flux:navlist.group>

                <flux:navlist.group :heading="__('System')" class="grid">
                    <flux:navlist.item icon="cog-6-tooth" :href="route('admin.settings')" :current="request()->routeIs('admin.settings')" wire:navigate>{{ __('Settings') }}</flux:navlist.item>
                    <flux:navlist.item icon="user" :href="route('admin.profile')" :current="request()->routeIs('admin.profile')" wire:navigate>{{ __('Admin Profile') }}</flux:navlist.item>
                </flux:navlist.group>
            </flux:navlist>

            <flux:spacer />

            <!-- Desktop admin menu -->
            <flux:dropdown class="hidden lg:block" position="bottom" align="start">
                <button
                    type="button"
                    class="inline-flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm font-medium text-zinc-700 transition hover:bg-zinc-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 dark:text-zinc-200 dark:hover:bg-zinc-800"
                    aria-label="{{ __('Account settings menu') }}"
                    data-test="admin-menu-button"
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
                                    <span class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black">
                                        {{ auth()->user()->initials() }}
                                    </span>
                                </span>
                                <div class="grid flex-1 text-start text-sm leading-tight min-w-0">
                                    <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                    <span class="truncate text-xs ig-break-id">{{ auth()->user()->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('admin.profile')" icon="user" wire:navigate>{{ __('Admin Profile') }}</flux:menu.item>
                        <flux:menu.item :href="route('admin.settings')" icon="cog-6-tooth" wire:navigate>{{ __('Settings') }}</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full" data-test="admin-logout-button">
                            {{ __('Log Out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:sidebar>

        <!-- Mobile admin bar -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 min-w-0">
                <img src="{{ asset('assets/logos/favicon.png') }}" alt="" class="w-7 h-7 object-contain">
                <span class="font-extrabold tracking-tight text-[15px] truncate">Crescias <span style="color: var(--ig-learn);">Admin</span></span>
            </a>

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <button
                    type="button"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-full text-zinc-600 transition hover:bg-zinc-100 hover:text-zinc-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                    aria-label="{{ __('Account settings menu') }}"
                    data-test="admin-menu-button-mobile"
                >
                    <x-settings-gear-icon />
                </button>

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    <span class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black">
                                        {{ auth()->user()->initials() }}
                                    </span>
                                </span>
                                <div class="grid flex-1 text-start text-sm leading-tight min-w-0">
                                    <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                    <span class="truncate text-xs ig-break-id">{{ auth()->user()->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('admin.profile')" icon="user" wire:navigate>{{ __('Admin Profile') }}</flux:menu.item>
                        <flux:menu.item :href="route('admin.settings')" icon="cog-6-tooth" wire:navigate>{{ __('Settings') }}</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full" data-test="admin-logout-button">
                            {{ __('Log Out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        <flux:main>
            <div class="px-4 pt-4 sm:px-6">
                @livewire('auth.verify-email-banner')
            </div>
            {{ $slot }}
        </flux:main>

        @fluxScripts
        @include('partials.script')
    </body>
</html>
