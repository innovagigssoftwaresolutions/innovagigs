<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-6 min-w-0">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h1 class="ig-display text-[22px] sm:text-[26px]">Admin Dashboard</h1>
                <p class="ig-meta mt-1 text-[13px]">Real platform data. Nothing here is fabricated.</p>
            </div>
            @if ($pendingApplications > 0)
                <a href="{{ route('admin.educator-applications.index', ['status' => 'pending']) }}" class="ig-btn ig-btn-ghost" style="min-height: 40px; font-size: 13px;">
                    {{ formatNumber($pendingApplications) }} pending {{ \Illuminate\Support\Str::plural('application', $pendingApplications) }} →
                </a>
            @endif
        </header>

        {{-- Stat cards (compact SaaS scale, abbreviated counts, exact in title) --}}
        <section aria-label="Platform statistics" class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="ig-card ig-stat">
                <div class="ig-stat-ic" aria-hidden="true">👥</div>
                <div class="min-w-0">
                    <p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($totalUsers) }}">{{ formatNumber($totalUsers) }}</p>
                    <p class="ig-stat-label">Total Users</p>
                </div>
            </div>
            <div class="ig-card ig-stat">
                <div class="ig-stat-ic" aria-hidden="true">🎓</div>
                <div class="min-w-0">
                    <p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($totalCreators) }}">{{ formatNumber($totalCreators) }}</p>
                    <p class="ig-stat-label">Creators</p>
                </div>
            </div>
            <div class="ig-card ig-stat">
                <div class="ig-stat-ic" aria-hidden="true">📚</div>
                <div class="min-w-0">
                    <p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($publishedCourses) }}">{{ formatNumber($publishedCourses) }}</p>
                    <p class="ig-stat-label">Published Courses</p>
                </div>
            </div>
            <a href="{{ route('admin.courses.index', ['status' => 'pending_review']) }}" class="ig-card ig-stat ig-card-hover" wire:navigate>
                <div class="ig-stat-ic" aria-hidden="true">🕓</div>
                <div class="min-w-0">
                    <p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($pendingCourses) }}">{{ formatNumber($pendingCourses) }}</p>
                    <p class="ig-stat-label">Awaiting review</p>
                </div>
            </a>
            <div class="ig-card ig-stat">
                <div class="ig-stat-ic" aria-hidden="true">🛒</div>
                <div class="min-w-0">
                    <p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($purchaseCount) }}">{{ formatNumber($purchaseCount) }}</p>
                    <p class="ig-stat-label">Purchases</p>
                </div>
            </div>
            <div class="ig-card ig-stat">
                <div class="ig-stat-ic" aria-hidden="true">💰</div>
                <div class="min-w-0">
                    {{-- Money keeps full precision — never abbreviated. --}}
                    <div class="space-y-0.5">
                        @forelse($settledSalesByEnvironment as $sale)
                            @php
                                $currency = $sale['settlement_currency'];
                                $symbol = $currency === 'USD' ? '$' : ($currency === 'NGN' ? '₦' : $currency . ' ');
                                $environment = $sale['gateway_environment'] ? ucfirst($sale['gateway_environment']) : 'Unknown environment';
                            @endphp
                            <p class="font-extrabold text-[14px] break-words" title="{{ $environment }} · {{ $currency }} {{ number_format((float) $sale['total'], 2) }}">
                                {{ $symbol }}{{ number_format((float) $sale['total'], 2) }}
                                <span class="ig-meta text-[11px] font-semibold">{{ $environment }} · {{ $currency }}</span>
                            </p>
                        @empty
                            <p class="ig-stat-num text-[17px]">—</p>
                        @endforelse
                    </div>
                    <p class="ig-stat-label">Sales after gateway fees</p>
                </div>
            </div>
            <div class="ig-card ig-stat">
                <div class="ig-stat-ic" aria-hidden="true">⭐</div>
                <div class="min-w-0">
                    <p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($reviewsCount) }}">{{ formatNumber($reviewsCount) }}</p>
                    <p class="ig-stat-label">Reviews</p>
                </div>
            </div>
            <div class="ig-card ig-stat">
                <div class="ig-stat-ic" aria-hidden="true">⛔</div>
                <div class="min-w-0">
                    <p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($suspendedUsers) }}">{{ formatNumber($suspendedUsers) }}</p>
                    <p class="ig-stat-label">Suspended Users</p>
                </div>
            </div>
            <div class="ig-card ig-stat">
                <div class="ig-stat-ic" aria-hidden="true">🚫</div>
                <div class="min-w-0">
                    <p class="ig-stat-num" title="{{ \App\Support\NumberFormat::full($suspendedCourses) }}">{{ formatNumber($suspendedCourses) }}</p>
                    <p class="ig-stat-label">Suspended Courses</p>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            {{-- Recent purchases --}}
            <section aria-label="Recent purchases" class="ig-card overflow-hidden min-w-0">
                <div class="flex items-end justify-between px-4 pt-4 pb-2">
                    <h2 class="ig-h2 text-[16px]">Recent purchases</h2>
                    <a href="{{ route('admin.purchases.index') }}" class="ig-meta font-bold hover:underline text-[12.5px] shrink-0">View all →</a>
                </div>
                @if ($recentPurchases->isEmpty())
                    <p class="ig-meta px-4 pb-5 text-[13px]">No purchases yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-[13px] min-w-[460px]">
                            <tbody>
                                @foreach ($recentPurchases as $p)
                                    <tr class="border-t first:border-0" style="border-color: var(--ig-line);">
                                        <td class="px-4 py-2.5 min-w-0">
                                            <p class="font-bold break-words">{{ $p->course->name ?? '—' }}</p>
                                            <p class="ig-meta text-[12px] break-words">{{ $p->user->name ?? '—' }}</p>
                                        </td>
                                        <td class="px-4 py-2.5 text-right whitespace-nowrap font-bold">{{ $p->paidAmountLabel() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            {{-- Newest users --}}
            <section aria-label="Newest users" class="ig-card overflow-hidden min-w-0">
                <div class="flex items-end justify-between px-4 pt-4 pb-2">
                    <h2 class="ig-h2 text-[16px]">Newest users</h2>
                    <a href="{{ route('admin.users.index') }}" class="ig-meta font-bold hover:underline text-[12.5px] shrink-0">View all →</a>
                </div>
                @if ($recentUsers->isEmpty())
                    <p class="ig-meta px-4 pb-5 text-[13px]">No users yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-[13px] min-w-[460px]">
                            <tbody>
                                @foreach ($recentUsers as $u)
                                    <tr class="border-t first:border-0" style="border-color: var(--ig-line);">
                                        <td class="px-4 py-2.5 min-w-0">
                                            <p class="font-bold break-words">{{ $u->name }}</p>
                                            <p class="ig-meta text-[12px] ig-break-id">{{ $u->email }}</p>
                                        </td>
                                        <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                            <span class="inline-block px-2 py-0.5 rounded-full text-[11.5px] font-bold"
                                                style="{{ $u->suspended_at ? 'background:#fee2e2; color:#b91c1c;' : 'background:#dcfce7; color:#15803d;' }}">
                                                {{ $u->suspended_at ? 'Suspended' : ucfirst($u->role ?? 'user') }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </div>
</div>
