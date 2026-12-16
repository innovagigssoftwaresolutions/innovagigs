<div class="ig-page ig-no-overflow rounded-3xl px-4 py-6 sm:p-8">
    <div class="max-w-7xl mx-auto space-y-5">
    <header>
        <h1 class="ig-display text-[22px] sm:text-[26px]">Course Sales</h1>
        <p class="ig-meta mt-1 text-[13px]">Verified paid purchases for your courses. Amounts stay in their recorded currencies.</p>
    </header>

    @if($enrollments->isEmpty())
        <div class="ig-card p-8 text-center">
            <p class="font-bold text-[15px]">No verified sales yet</p>
            <p class="text-[13.5px] mt-1" style="color: var(--ig-muted);">Verified purchases of your courses will appear here.</p>
        </div>
    @else
        {{-- Mobile cards --}}
        <div class="grid gap-3 sm:hidden">
            @foreach($enrollments as $e)
                @php
                    $payment = $e->payment;
                    $paidCurrency = $payment->currency;
                    $paidSymbol = $paidCurrency === 'USD' ? '$' : ($paidCurrency === 'NGN' ? '₦' : $paidCurrency . ' ');
                    $feeCurrency = $payment->processing_fee_currency;
                    $feeSymbol = $feeCurrency === 'USD' ? '$' : ($feeCurrency === 'NGN' ? '₦' : ($feeCurrency ? $feeCurrency . ' ' : ''));
                    $settlementCurrency = $payment->settlement_currency;
                    $settlementSymbol = $settlementCurrency === 'USD' ? '$' : ($settlementCurrency === 'NGN' ? '₦' : ($settlementCurrency ? $settlementCurrency . ' ' : ''));
                @endphp
                <div class="ig-card p-4 min-w-0">
                    <div class="flex items-start justify-between gap-2">
                        <p class="font-bold text-[14px] min-w-0 break-words">{{ $e->course->name ?? '—' }}</p>
                        <span class="inline-block px-2.5 py-1 rounded-full text-[11.5px] font-bold shrink-0"
                            style="background:#dcfce7; color:#15803d;">{{ ucfirst(str_replace('_', ' ', $payment->status)) }}</span>
                    </div>
                    <p class="text-[13px] mt-1 break-words">{{ $e->user->name ?? '—' }}</p>
                    <p class="ig-break-id text-[12px] mt-0.5" style="color: var(--ig-muted);">{{ $e->user->email ?? '' }}</p>
                    <p class="ig-meta text-[12.5px] mt-2">{{ $e->purchased_at?->format('M d, Y H:i') ?? $e->created_at->format('M d, Y H:i') }}</p>
                    <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 text-[12.5px]">
                        <div><dt class="ig-meta">Student paid</dt><dd class="font-bold">{{ $paidSymbol }}{{ number_format((float) ($payment->actual_collected_amount ?? $payment->gross_amount), 2) }} {{ $paidCurrency }}</dd></div>
                        <div><dt class="ig-meta">Processing fee</dt><dd class="font-bold">{{ $payment->processing_fee !== null ? $feeSymbol . number_format((float) $payment->processing_fee, 2) . ' ' . $feeCurrency : 'Not recorded' }}</dd></div>
                        <div><dt class="ig-meta">Crescias commission</dt><dd class="font-bold">{{ number_format((float) $payment->commission_percentage, 2) }}% · {{ $settlementSymbol }}{{ number_format((float) $payment->commission_amount, 2) }} {{ $settlementCurrency }}</dd></div>
                        <div><dt class="ig-meta">Educator earnings</dt><dd class="font-bold">{{ $settlementSymbol }}{{ number_format((float) $payment->educator_net, 2) }} {{ $settlementCurrency }}</dd></div>
                        <div><dt class="ig-meta">Wallet credited</dt><dd class="font-bold">{{ $settlementCurrency ?: '—' }}</dd></div>
                        <div><dt class="ig-meta">Environment</dt><dd class="font-bold">{{ $payment->gateway_environment ? ucfirst($payment->gateway_environment) : 'Unknown' }}</dd></div>
                    </dl>
                    <p class="ig-meta text-[11.5px] mt-3 break-all">Reference: {{ $payment->internal_reference }}</p>
                    @if ($payment->gateway_charge_id)
                        <p class="ig-meta text-[11.5px] mt-1 break-all">Transaction: {{ $payment->gateway_charge_id }}</p>
                    @endif
                </div>
            @endforeach
        </div>
        {{-- Desktop table --}}
        <div class="ig-card overflow-hidden hidden sm:block">
            <div class="overflow-x-auto">
                <table class="w-full text-[12.5px] min-w-[1280px]">
                    <thead>
                        <tr class="text-left border-b" style="border-color: var(--ig-line); color: var(--ig-muted);">
                            <th class="px-4 py-3 font-bold">Course</th>
                            <th class="px-4 py-3 font-bold">Learner</th>
                            <th class="px-4 py-3 font-bold">Date</th>
                            <th class="px-4 py-3 font-bold text-right">Student paid</th>
                            <th class="px-4 py-3 font-bold text-right">Processing fee</th>
                            <th class="px-4 py-3 font-bold text-right">Commission</th>
                            <th class="px-4 py-3 font-bold text-right">Educator earnings</th>
                            <th class="px-4 py-3 font-bold">Wallet</th>
                            <th class="px-4 py-3 font-bold">Environment / status</th>
                            <th class="px-4 py-3 font-bold">Reference</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($enrollments as $e)
                            @php
                                $payment = $e->payment;
                                $paidSymbol = $payment->currency === 'USD' ? '$' : ($payment->currency === 'NGN' ? '₦' : $payment->currency . ' ');
                                $feeSymbol = $payment->processing_fee_currency === 'USD' ? '$' : ($payment->processing_fee_currency === 'NGN' ? '₦' : ($payment->processing_fee_currency ? $payment->processing_fee_currency . ' ' : ''));
                                $netSymbol = $payment->settlement_currency === 'USD' ? '$' : ($payment->settlement_currency === 'NGN' ? '₦' : ($payment->settlement_currency ? $payment->settlement_currency . ' ' : ''));
                            @endphp
                            <tr class="border-b last:border-0" style="border-color: var(--ig-line);">
                                <td class="px-4 py-3 font-bold break-words min-w-0 max-w-[260px]">{{ $e->course->name ?? '—' }}</td>
                                <td class="px-4 py-3 min-w-0"><span class="block break-words">{{ $e->user->name ?? '—' }}</span><span class="ig-break-id block text-[12px]" style="color: var(--ig-muted);">{{ $e->user->email ?? '' }}</span></td>
                                <td class="px-4 py-3 whitespace-nowrap" style="color: var(--ig-muted);">{{ $e->purchased_at?->format('M d, Y H:i') ?? $e->created_at->format('M d, Y H:i') }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">{{ $paidSymbol }}{{ number_format((float) ($payment->actual_collected_amount ?? $payment->gross_amount), 2) }} {{ $payment->currency }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">{{ $payment->processing_fee !== null ? $feeSymbol . number_format((float) $payment->processing_fee, 2) . ' ' . $payment->processing_fee_currency : 'Not recorded' }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">{{ number_format((float) $payment->commission_percentage, 2) }}% · {{ $netSymbol }}{{ number_format((float) $payment->commission_amount, 2) }} {{ $payment->settlement_currency }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap font-bold">{{ $netSymbol }}{{ number_format((float) $payment->educator_net, 2) }} {{ $payment->settlement_currency }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $payment->settlement_currency ?? '—' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $payment->gateway_environment ? ucfirst($payment->gateway_environment) : 'Unknown' }} · {{ ucfirst(str_replace('_', ' ', $payment->status)) }}</td>
                                <td class="px-4 py-3 min-w-0"><span class="block break-all">{{ $payment->internal_reference }}</span>@if ($payment->gateway_charge_id)<span class="ig-meta block break-all">{{ $payment->gateway_charge_id }}</span>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-4">{{ $enrollments->links() }}</div>
    @endif
    </div>
</div>
