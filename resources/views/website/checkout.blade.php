@extends('website.layout')

@section('content')
    <main class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
        <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-primary">Secure Checkout</p>
                <h1 class="mt-1 text-3xl font-bold tracking-tight sm:text-4xl">Complete Your Order</h1>
            </div>
            <a href="{{ route('home') }}#book" class="text-sm font-medium text-muted-foreground hover:text-foreground">
                &larr; Back to booking
            </a>
        </div>

        @if (! $booking)
            <div class="mx-auto max-w-xl rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm sm:p-8">
                <h2 class="text-xl font-semibold">Find your booking</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Enter your booking number (for example <code class="rounded bg-muted px-1.5 py-0.5 font-mono text-xs">SAI-ABC123</code>) to proceed to checkout.
                </p>
                @if ($bookingNo !== '')
                    <div class="mt-4 rounded-lg border border-destructive/30 bg-destructive/10 p-3 text-sm text-destructive">
                        No booking was found for <strong>{{ $bookingNo }}</strong>.
                    </div>
                @endif
                <form method="get" action="{{ route('checkout.show') }}" class="mt-5 flex flex-col gap-3 sm:flex-row">
                    <input
                        type="text"
                        name="booking"
                        required
                        value="{{ $bookingNo }}"
                        placeholder="Booking number"
                        class="h-10 flex-1 rounded-md border border-input bg-background px-3 text-sm uppercase placeholder:normal-case focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    />
                    <button
                        type="submit"
                        class="inline-flex h-10 items-center justify-center rounded-md bg-primary px-5 text-sm font-semibold text-primary-foreground hover:opacity-90"
                    >
                        Continue
                    </button>
                </form>
            </div>
        @elseif ($existingPaidOrder)
            <div class="mx-auto max-w-xl rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-6 text-sm sm:p-8">
                <h2 class="text-xl font-semibold text-foreground">Booking already paid</h2>
                <p class="mt-2 text-muted-foreground">
                    Booking <strong class="font-mono text-foreground">{{ $booking->booking_no }}</strong> has already been paid under order
                    <strong class="font-mono text-foreground">{{ $existingPaidOrder->order_number }}</strong>.
                </p>
                <a
                    href="{{ route('checkout.received', ['orderNumber' => $existingPaidOrder->order_number, 'key' => $existingPaidOrder->order_key]) }}"
                    class="mt-5 inline-flex h-10 items-center justify-center rounded-md bg-primary px-5 text-sm font-semibold text-primary-foreground hover:opacity-90"
                >
                    View Order Receipt
                </a>
            </div>
        @else
            @php
                $nameParts = preg_split('/\s+/', trim($booking->name), 2);
                $firstName = $nameParts[0] ?? '';
                $lastName = $nameParts[1] ?? '';
            @endphp
            <form
                id="checkout-form"
                action="{{ route('api.public.checkout.store') }}"
                data-verify-url="{{ route('api.public.checkout.razorpay.verify') }}"
                data-fail-url="{{ route('api.public.checkout.razorpay.fail') }}"
                data-booking-no="{{ $booking->booking_no }}"
                class="grid grid-cols-1 gap-8 lg:grid-cols-12"
            >
                <div class="space-y-6 lg:col-span-7">
                    <section class="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm">
                        <h2 class="text-lg font-semibold">Billing details</h2>
                        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="billing_first_name" class="mb-1.5 block text-xs font-medium">First name *</label>
                                <input id="billing_first_name" name="first_name" type="text" required value="{{ $firstName }}" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                            </div>
                            <div>
                                <label for="billing_last_name" class="mb-1.5 block text-xs font-medium">Last name</label>
                                <input id="billing_last_name" name="last_name" type="text" value="{{ $lastName }}" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                            </div>
                            <div>
                                <label for="billing_email" class="mb-1.5 block text-xs font-medium">Email address *</label>
                                <input id="billing_email" name="email" type="email" required value="{{ $booking->email }}" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                            </div>
                            <div>
                                <label for="billing_phone" class="mb-1.5 block text-xs font-medium">Phone number *</label>
                                <input id="billing_phone" name="phone" type="tel" required value="{{ $booking->phone }}" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                            </div>
                            <div class="sm:col-span-2">
                                <label for="billing_address_1" class="mb-1.5 block text-xs font-medium">Street address</label>
                                <input id="billing_address_1" name="address_1" type="text" placeholder="House number and street name" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                            </div>
                            <div>
                                <label for="billing_city" class="mb-1.5 block text-xs font-medium">City</label>
                                <input id="billing_city" name="city" type="text" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                            </div>
                            <div>
                                <label for="billing_state" class="mb-1.5 block text-xs font-medium">State</label>
                                <input id="billing_state" name="state" type="text" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                            </div>
                            <div>
                                <label for="billing_postcode" class="mb-1.5 block text-xs font-medium">Postcode / PIN</label>
                                <input id="billing_postcode" name="postcode" type="text" maxlength="20" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                            </div>
                            <div>
                                <label for="billing_country" class="mb-1.5 block text-xs font-medium">Country</label>
                                <input id="billing_country" name="country" type="text" value="IN" maxlength="2" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm uppercase focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                            </div>
                            <div class="sm:col-span-2">
                                <label for="customer_note" class="mb-1.5 block text-xs font-medium">Order notes (optional)</label>
                                <textarea id="customer_note" name="customer_note" rows="3" placeholder="Pickup instructions, GST details, or special requests..." class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">{{ $booking->note }}</textarea>
                            </div>
                        </div>
                    </section>
                </div>

                <div class="space-y-6 lg:col-span-5">
                    <section class="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm">
                        <h2 class="text-lg font-semibold">Your order</h2>
                        <div class="mt-4 space-y-3 border-b border-border pb-4 text-sm">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <p class="font-medium">{{ $booking->vehicle_type ?: 'Taxi Ride' }}</p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ $booking->pickup_location }} &rarr; {{ $booking->drop_location }}
                                    </p>
                                    <p class="mt-1 text-xs text-muted-foreground">
                                        Booking: <span class="font-mono font-medium text-foreground">{{ $booking->booking_no }}</span>
                                        @if ($booking->ride_date)
                                            &middot; {{ $booking->ride_date->format('d M Y') }} {{ $booking->ride_time }}
                                        @endif
                                    </p>
                                </div>
                                <span class="font-semibold">&#8377;{{ number_format((float) $booking->fare, 2) }}</span>
                            </div>
                        </div>

                        <div class="mt-4 space-y-2 text-sm">
                            <div class="flex items-center justify-between text-muted-foreground">
                                <span>Subtotal</span>
                                <span>&#8377;{{ number_format((float) $booking->fare, 2) }}</span>
                            </div>
                            <div class="flex items-center justify-between border-t border-border pt-3 text-base font-bold">
                                <span>Total ({{ $currency }})</span>
                                <span>&#8377;{{ number_format((float) $booking->fare, 2) }}</span>
                            </div>
                        </div>

                        <div class="mt-6 space-y-3">
                            <p class="text-sm font-semibold">Payment method</p>
                            @forelse ($gateways as $index => $gateway)
                                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-border bg-background p-3.5 transition-colors hover:bg-muted/40">
                                    <input
                                        type="radio"
                                        name="payment_method"
                                        value="{{ $gateway['id'] }}"
                                        {{ $index === 0 ? 'checked' : '' }}
                                        class="mt-1 accent-primary"
                                    />
                                    <span class="grid gap-0.5 text-sm">
                                        <span class="font-medium">{{ $gateway['title'] }}</span>
                                        @if (! empty($gateway['description']))
                                            <span class="text-xs text-muted-foreground">{{ $gateway['description'] }}</span>
                                        @endif
                                    </span>
                                </label>
                            @empty
                                <div class="rounded-lg border border-destructive/30 bg-destructive/10 p-3 text-sm text-destructive">
                                    No payment methods are currently enabled. Please contact support.
                                </div>
                            @endforelse
                        </div>

                        <div id="checkout-feedback" class="mt-4 hidden rounded-lg border p-3 text-sm" role="alert"></div>

                        <button
                            id="checkout-submit"
                            type="submit"
                            @disabled(empty($gateways))
                            class="mt-5 inline-flex h-11 w-full items-center justify-center rounded-md bg-primary px-6 text-sm font-semibold text-primary-foreground shadow-sm transition-opacity hover:opacity-90 disabled:pointer-events-none disabled:opacity-50"
                        >
                            Place Order
                        </button>
                    </section>
                </div>
            </form>
        @endif
    </main>
@endsection
