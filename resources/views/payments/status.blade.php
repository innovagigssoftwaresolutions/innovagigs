<x-layouts.public title="Payment status">
    @php
        $symbol = match ($payment->currency) {
            'NGN' => '₦',
            'USD' => '$',
            default => $payment->currency . ' ',
        };
        $amount = $payment->actual_collected_amount ?? $payment->gross_amount;
    @endphp

    <main class="max-w-3xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
        <section class="ig-card p-6 sm:p-9 text-center" aria-live="polite">
            @if ($state === 'success')
                <div class="mx-auto size-14 rounded-full flex items-center justify-center text-2xl font-extrabold"
                    style="background:#dcfce7; color:#15803d;" aria-hidden="true">✓</div>
                <p class="ig-eyebrow mt-5">Purchase confirmed</p>
                <h1 class="ig-display text-[26px] sm:text-[32px] mt-2">Payment successful!</h1>
                <p class="ig-meta mt-3 text-[15px] leading-relaxed">
                    Your purchase of <strong class="text-slate-900">{{ $course->name }}</strong> is confirmed.
                    You can now access your course and start learning.
                </p>
                <div class="ig-card mt-6 p-4 sm:p-5 text-left">
                    <dl class="grid gap-3 text-[13.5px] sm:grid-cols-2">
                        <div>
                            <dt class="ig-meta">Amount paid</dt>
                            <dd class="font-extrabold mt-0.5">{{ $symbol }}{{ number_format((float) $amount, 2) }}</dd>
                        </div>
                        <div>
                            <dt class="ig-meta">Payment currency</dt>
                            <dd class="font-extrabold mt-0.5">{{ $payment->currency }}</dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="ig-meta">Confirmation reference</dt>
                            <dd class="font-bold mt-0.5 break-all">{{ $payment->internal_reference }}</dd>
                        </div>
                        @if ($payment->gateway_charge_id)
                            <div class="min-w-0">
                                <dt class="ig-meta">Transaction ID</dt>
                                <dd class="font-bold mt-0.5 break-all">{{ $payment->gateway_charge_id }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>
                <a href="{{ route('my-course', $course->slug) }}" class="ig-btn ig-btn-primary mt-6 min-h-12 px-7">
                    Start Learning <span aria-hidden="true">→</span>
                </a>
            @elseif ($state === 'failed' || $state === 'cancelled')
                <div class="mx-auto size-14 rounded-full flex items-center justify-center text-2xl font-extrabold"
                    style="background:#fee2e2; color:#b91c1c;" aria-hidden="true">!</div>
                <p class="ig-eyebrow mt-5">Payment not completed</p>
                <h1 class="ig-display text-[26px] sm:text-[32px] mt-2">
                    {{ $state === 'cancelled' ? 'Checkout cancelled' : 'Payment could not be confirmed' }}
                </h1>
                <p class="ig-meta mt-3 text-[15px] leading-relaxed">
                    No course access was granted. You can return to checkout and try again.
                </p>
                <a href="{{ route('checkout', $course->slug) }}" class="ig-btn ig-btn-primary mt-6 min-h-12 px-7">
                    Try Again
                </a>
            @else
                <div class="mx-auto size-14 rounded-full flex items-center justify-center"
                    style="background:#fef3c7; color:#92400e;" role="status" aria-label="Payment is being confirmed">
                    <svg aria-hidden="true" class="size-7 animate-spin" viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"></circle>
                        <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
                    </svg>
                </div>
                <p class="ig-eyebrow mt-5">Payment status</p>
                <h1 class="ig-display text-[26px] sm:text-[32px] mt-2">We're confirming your payment</h1>
                <p id="payment-status-copy" class="ig-meta mt-3 text-[15px] leading-relaxed">
                    @if ($returnType === 'cancel')
                        We couldn’t yet confirm whether checkout completed. Please do not pay again while we check.
                    @else
                        Your payment is being checked. Please do not pay again. We'll update your course access as soon as confirmation is complete.
                    @endif
                </p>
                <p class="mt-4 text-[13px]">
                    <span class="ig-meta">Course:</span>
                    <strong>{{ $course->name }}</strong>
                </p>
                <p class="mt-1 text-[13px]">
                    <span class="ig-meta">Payment:</span>
                    <strong>{{ $symbol }}{{ number_format((float) $amount, 2) }} {{ $payment->currency }}</strong>
                </p>
                <p class="mt-1 text-[12.5px] break-all ig-meta">Reference: {{ $payment->internal_reference }}</p>
                <a href="{{ request()->fullUrl() }}" class="ig-btn ig-btn-ghost mt-6 min-h-11 px-6">
                    Check status
                </a>
            @endif
        </section>
    </main>

    @if ($state === 'pending')
        <script>
            (() => {
                const message = document.getElementById('payment-status-copy');
                const statusUrl = @json(route('payment.status', $payment->internal_reference));

                const checkStatus = async () => {
                    try {
                        const response = await fetch(statusUrl, {
                            headers: { Accept: 'application/json' },
                            cache: 'no-store',
                            credentials: 'same-origin',
                        });
                        if (!response.ok) {
                            throw new Error('Payment status request failed.');
                        }
                        const result = await response.json();
                        if (result.state !== 'pending') {
                            window.location.reload();
                            return;
                        }
                    } catch {
                        message.textContent = 'We could not refresh the status just now. Please do not pay again; use “Check status” to try again.';
                    }

                    window.setTimeout(checkStatus, 8000);
                };

                window.setTimeout(checkStatus, 8000);
            })();
        </script>
    @endif
</x-layouts.public>
