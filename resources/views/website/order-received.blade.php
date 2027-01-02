@extends('website.layout')

@section('content')
    <main class="mx-auto max-w-4xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
        <div class="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-border pb-6">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-primary">Order Confirmation</p>
                    <h1 class="mt-1 text-3xl font-bold tracking-tight">
                        @if ($order->payment_status?->value === 'paid')
                            Thank you. Your payment is confirmed.
                        @elseif ($order->status?->value === 'failed')
                            Payment could not be completed.
                        @else
                            Thank you. Your order has been received.
                        @endif
                    </h1>
                </div>
                <span class="rounded-md bg-secondary px-3 py-1 text-xs font-semibold text-secondary-foreground">
                    {{ $order->status?->label() }}
                </span>
            </div>

            <dl class="mt-6 grid grid-cols-2 gap-4 rounded-lg border border-border bg-muted/40 p-4 text-sm sm:grid-cols-4">
                <div>
                    <dt class="text-xs text-muted-foreground">Order number</dt>
                    <dd class="mt-1 font-mono font-bold">{{ $order->order_number }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">Date</dt>
                    <dd class="mt-1 font-medium">{{ $order->created_at?->format('d M Y') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">Total</dt>
                    <dd class="mt-1 font-bold">&#8377;{{ number_format((float) $order->total_amount, 2) }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">Payment method</dt>
                    <dd class="mt-1 font-medium">{{ $order->payment_method_title }}</dd>
                </div>
            </dl>

            @if ($razorpay)
                <div
                    id="retry-razorpay-box"
                    class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-lg border border-amber-500/30 bg-amber-500/10 p-4 text-sm"
                    data-order-number="{{ $order->order_number }}"
                    data-order-key="{{ $order->order_key }}"
                    data-key-id="{{ $razorpay['key_id'] }}"
                    data-razorpay-order-id="{{ $razorpay['order_id'] }}"
                    data-amount="{{ $razorpay['amount'] }}"
                    data-currency="{{ $razorpay['currency'] }}"
                    data-name="{{ config('app.name', 'Sai Taxi Services') }}"
                    data-email="{{ $order->billing_email }}"
                    data-phone="{{ $order->billingAddress?->phone }}"
                    data-customer-name="{{ $order->billingAddress?->fullName() }}"
                    data-verify-url="{{ route('api.public.checkout.razorpay.verify') }}"
                    data-fail-url="{{ route('api.public.checkout.razorpay.fail') }}"
                >
                    <div>
                        <p class="font-semibold">Payment pending</p>
                        <p class="text-xs text-muted-foreground">Complete your Razorpay payment to confirm this order.</p>
                    </div>
                    <button
                        id="retry-razorpay-btn"
                        type="button"
                        class="inline-flex h-10 items-center justify-center rounded-md bg-primary px-5 text-sm font-semibold text-primary-foreground hover:opacity-90"
                    >
                        Pay Now with Razorpay
                    </button>
                </div>
                <div id="checkout-feedback" class="mt-3 hidden rounded-lg border p-3 text-sm" role="alert"></div>
            @endif

            <section class="mt-8">
                <h2 class="text-lg font-semibold">Order details</h2>
                <div class="mt-3 overflow-x-auto rounded-lg border border-border">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-muted/50 text-xs uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3 font-medium">Item</th>
                                <th class="px-4 py-3 text-right font-medium">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="px-4 py-3">
                                        <p class="font-medium">{{ $item->item_name }} &times; {{ $item->quantity }}</p>
                                        @if ($item->meta->isNotEmpty())
                                            <ul class="mt-1 space-y-0.5 text-xs text-muted-foreground">
                                                @foreach ($item->meta as $meta)
                                                    @if (in_array($meta->meta_key, ['_booking_no', '_ride_date', '_ride_time', '_trip_type'], true))
                                                        <li>{{ ucfirst(str_replace('_', ' ', ltrim($meta->meta_key, '_'))) }}: {{ $meta->meta_value }}</li>
                                                    @endif
                                                @endforeach
                                            </ul>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-medium">&#8377;{{ number_format((float) $item->total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t border-border bg-muted/30">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Total</th>
                                <td class="px-4 py-3 text-right text-base font-bold">&#8377;{{ number_format((float) $order->total_amount, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            @if ($order->billingAddress)
                <section class="mt-8 grid gap-6 sm:grid-cols-2">
                    <div class="rounded-lg border border-border p-4 text-sm">
                        <h3 class="font-semibold">Billing address</h3>
                        <p class="mt-2 text-muted-foreground">
                            {{ $order->billingAddress->fullName() }}<br>
                            @if ($order->billingAddress->address_1)
                                {{ $order->billingAddress->address_1 }}<br>
                            @endif
                            @if ($order->billingAddress->city || $order->billingAddress->state || $order->billingAddress->postcode)
                                {{ collect([$order->billingAddress->city, $order->billingAddress->state, $order->billingAddress->postcode])->filter()->implode(', ') }}<br>
                            @endif
                            {{ $order->billingAddress->email }}<br>
                            {{ $order->billingAddress->phone }}
                        </p>
                    </div>
                    <div class="rounded-lg border border-border p-4 text-sm">
                        <h3 class="font-semibold">Payment status</h3>
                        <p class="mt-2 capitalize text-muted-foreground">{{ $order->payment_status?->value }}</p>
                        @if ($order->transaction_id)
                            <p class="mt-1 font-mono text-xs text-muted-foreground">Txn: {{ $order->transaction_id }}</p>
                        @endif
                    </div>
                </section>
            @endif

            @php
                $customerNotes = $order->notes->where('is_customer_note', true);
            @endphp
            @if ($customerNotes->isNotEmpty())
                <section class="mt-8">
                    <h2 class="text-lg font-semibold">Updates</h2>
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach ($customerNotes as $note)
                            <li class="rounded-lg border border-border bg-muted/30 p-3">
                                <p>{{ $note->content }}</p>
                                <p class="mt-1 text-xs text-muted-foreground">{{ $note->created_at?->format('d M Y, h:i A') }}</p>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </main>
@endsection
