<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Sai Taxi Services — Reliable 24/7 city rides, airport transfers, outstation cabs, and corporate chauffeur services with transparent fares.">
    <title>{{ config('app.name', 'Sai Taxi Services') }} — Reliable 24/7 Taxi &amp; Cab Booking</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/website.css', 'resources/js/website.js'])

    <style id="website-theme-vars">{!! $websiteThemeCss !!}</style>
    <script>
        (function () {
            try {
                var storedMode = localStorage.getItem('sai-taxi-website-mode');
                var defaultMode = @json($websiteTheme['mode'] ?? 'light');
                var mode = storedMode || defaultMode;
                var isDark = mode === 'dark' || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                if (isDark) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
</head>
<body class="min-h-screen bg-background text-foreground antialiased">
    {{-- Header --}}
    <header class="sticky top-0 z-40 border-b border-border bg-background/85 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-bold tracking-tight text-foreground">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary text-primary-foreground shadow-sm">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/>
                        <circle cx="7" cy="17" r="2"/>
                        <path d="M9 17h6"/>
                        <circle cx="17" cy="17" r="2"/>
                    </svg>
                </span>
                <span class="text-base sm:text-lg">{{ config('app.name', 'Sai Taxi Services') }}</span>
            </a>

            <nav class="hidden items-center gap-6 text-sm font-medium text-muted-foreground md:flex">
                <a href="#services" class="transition-colors hover:text-foreground">Services</a>
                <a href="#fleet" class="transition-colors hover:text-foreground">Fleet &amp; Fares</a>
                <a href="#track" class="transition-colors hover:text-foreground">Track Ride</a>
                <a href="#how-it-works" class="transition-colors hover:text-foreground">How It Works</a>
            </nav>

            <div class="flex items-center gap-2">
                <button
                    id="theme-toggle"
                    type="button"
                    aria-label="Toggle dark mode"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-md border border-input bg-background text-foreground transition-colors hover:bg-accent hover:text-accent-foreground"
                >
                    <svg class="hidden h-4 w-4 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="4"/>
                        <path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>
                    </svg>
                    <svg class="block h-4 w-4 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
                    </svg>
                </button>
                <a
                    href="{{ route('admin') }}"
                    class="hidden items-center justify-center rounded-md border border-input bg-background px-3 py-2 text-sm font-medium text-foreground transition-colors hover:bg-accent hover:text-accent-foreground sm:inline-flex"
                >
                    Admin Panel
                </a>
                <a
                    href="#book"
                    class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm transition-opacity hover:opacity-90"
                >
                    Book a Ride
                </a>
            </div>
        </div>
    </header>

    <main>
        {{-- Hero & Quick Booking --}}
        <section id="book" class="relative overflow-hidden border-b border-border bg-secondary/50 py-14 sm:py-20">
            <div class="mx-auto grid max-w-7xl grid-cols-1 items-start gap-12 px-4 sm:px-6 lg:grid-cols-12 lg:px-8">
                <div class="lg:col-span-6 lg:pt-6">
                    <span class="inline-flex items-center gap-2 rounded-full border border-border bg-card px-3 py-1 text-xs font-medium text-muted-foreground shadow-sm">
                        <span class="h-2 w-2 rounded-full bg-primary"></span>
                        24/7 Dispatch &bull; City, Airport &amp; Outstation
                    </span>

                    <h1 class="mt-6 text-4xl font-extrabold tracking-tight text-foreground sm:text-5xl lg:text-6xl">
                        Safe, On-Time Cabs Whenever You Need to Go.
                    </h1>

                    <p class="mt-5 max-w-xl text-base leading-relaxed text-muted-foreground sm:text-lg">
                        Book clean, air-conditioned hatchbacks, sedans, SUVs, and executive luxury cars in seconds. Transparent upfront pricing, verified chauffeurs, and live ride tracking.
                    </p>

                    <div class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-3">
                        <div class="rounded-xl border border-border bg-card p-4 shadow-sm">
                            <p class="text-2xl font-bold text-foreground">24/7</p>
                            <p class="mt-1 text-xs text-muted-foreground">Instant Support</p>
                        </div>
                        <div class="rounded-xl border border-border bg-card p-4 shadow-sm">
                            <p class="text-2xl font-bold text-foreground">100%</p>
                            <p class="mt-1 text-xs text-muted-foreground">Verified Drivers</p>
                        </div>
                        <div class="col-span-2 rounded-xl border border-border bg-card p-4 shadow-sm sm:col-span-1">
                            <p class="text-2xl font-bold text-foreground">4.9/5</p>
                            <p class="mt-1 text-xs text-muted-foreground">Rider Rating</p>
                        </div>
                    </div>

                    <div class="mt-8 flex flex-wrap items-center gap-4 text-sm text-muted-foreground">
                        <a href="tel:+919800000000" class="inline-flex items-center gap-2 font-medium text-foreground hover:text-primary">
                            <svg class="h-4 w-4 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                            </svg>
                            +91 98000 00000
                        </a>
                        <span class="hidden sm:inline">&bull;</span>
                        <span>No hidden surge charges</span>
                    </div>
                </div>

                <div class="lg:col-span-6">
                    <div class="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-lg sm:p-7">
                        <div class="mb-5 flex items-center justify-between gap-4">
                            <div>
                                <h2 class="text-xl font-bold tracking-tight">Reserve Your Taxi</h2>
                                <p class="mt-0.5 text-sm text-muted-foreground">Get an instant fare estimate &amp; booking code.</p>
                            </div>
                            <span class="rounded-md bg-secondary px-2.5 py-1 text-xs font-semibold text-secondary-foreground">Instant Quote</span>
                        </div>

                        <form id="booking-form" class="space-y-4">
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="customer_name" class="mb-1.5 block text-xs font-medium text-foreground">Full Name *</label>
                                    <input
                                        id="customer_name"
                                        name="customer_name"
                                        type="text"
                                        required
                                        placeholder="Rahul Sharma"
                                        class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm text-foreground placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    />
                                </div>
                                <div>
                                    <label for="customer_phone" class="mb-1.5 block text-xs font-medium text-foreground">Phone Number *</label>
                                    <input
                                        id="customer_phone"
                                        name="customer_phone"
                                        type="tel"
                                        required
                                        placeholder="+91 98765 43210"
                                        class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm text-foreground placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="pickup_location" class="mb-1.5 block text-xs font-medium text-foreground">Pickup Location *</label>
                                    <input
                                        id="pickup_location"
                                        name="pickup_location"
                                        type="text"
                                        required
                                        placeholder="Railway Station, Gate 2"
                                        class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm text-foreground placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    />
                                </div>
                                <div>
                                    <label for="dropoff_location" class="mb-1.5 block text-xs font-medium text-foreground">Drop-off Location *</label>
                                    <input
                                        id="dropoff_location"
                                        name="dropoff_location"
                                        type="text"
                                        required
                                        placeholder="International Airport, T3"
                                        class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm text-foreground placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="pickup_at" class="mb-1.5 block text-xs font-medium text-foreground">Pickup Date &amp; Time *</label>
                                    <input
                                        id="pickup_at"
                                        name="pickup_at"
                                        type="datetime-local"
                                        required
                                        class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    />
                                </div>
                                <div>
                                    <label for="trip_type" class="mb-1.5 block text-xs font-medium text-foreground">Trip Type *</label>
                                    <select
                                        id="trip_type"
                                        name="trip_type"
                                        required
                                        class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    >
                                        <option value="one_way">One Way</option>
                                        <option value="round_trip">Round Trip</option>
                                        <option value="airport">Airport Transfer</option>
                                        <option value="hourly">Hourly Rental</option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div class="sm:col-span-1">
                                    <label for="vehicle_type_id" class="mb-1.5 block text-xs font-medium text-foreground">Vehicle *</label>
                                    <select
                                        id="vehicle_type_id"
                                        name="vehicle_type_id"
                                        required
                                        class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    >
                                        @forelse ($vehicleTypes as $vehicle)
                                            <option
                                                value="{{ $vehicle->id }}"
                                                data-base-fare="{{ $vehicle->base_fare }}"
                                                data-per-km="{{ $vehicle->per_km_rate }}"
                                            >
                                                {{ $vehicle->name }} ({{ $vehicle->capacity }} seats)
                                            </option>
                                        @empty
                                            <option value="">No vehicles available</option>
                                        @endforelse
                                    </select>
                                </div>
                                <div>
                                    <label for="passengers" class="mb-1.5 block text-xs font-medium text-foreground">Passengers *</label>
                                    <input
                                        id="passengers"
                                        name="passengers"
                                        type="number"
                                        min="1"
                                        max="16"
                                        value="2"
                                        required
                                        class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    />
                                </div>
                                <div>
                                    <label for="distance_km" class="mb-1.5 block text-xs font-medium text-foreground">Est. Distance (km)</label>
                                    <input
                                        id="distance_km"
                                        name="distance_km"
                                        type="number"
                                        min="1"
                                        max="5000"
                                        step="0.5"
                                        value="15"
                                        class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    />
                                </div>
                            </div>

                            <div>
                                <label for="notes" class="mb-1.5 block text-xs font-medium text-foreground">Special Instructions (optional)</label>
                                <input
                                    id="notes"
                                    name="notes"
                                    type="text"
                                    placeholder="Flight number, extra luggage, child seat..."
                                    class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm text-foreground placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                />
                            </div>

                            <div class="flex items-center justify-between rounded-lg border border-border bg-muted/60 px-4 py-3">
                                <div>
                                    <p class="text-xs font-medium text-muted-foreground">Estimated Fare</p>
                                    <p id="fare-breakdown" class="text-[11px] text-muted-foreground">Select vehicle &amp; distance</p>
                                </div>
                                <p id="estimated-fare" class="text-2xl font-bold tracking-tight text-foreground">&#8377;0.00</p>
                            </div>

                            <div id="booking-feedback" class="hidden rounded-lg border p-3 text-sm" role="status"></div>

                            <button
                                id="booking-submit"
                                type="submit"
                                class="inline-flex h-11 w-full items-center justify-center rounded-md bg-primary px-6 text-sm font-semibold text-primary-foreground shadow-sm transition-opacity hover:opacity-90 disabled:pointer-events-none disabled:opacity-50"
                            >
                                Confirm Booking Request
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        {{-- Services --}}
        <section id="services" class="py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-wider text-primary">Our Services</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-foreground sm:text-4xl">Every journey, handled with care</h2>
                    <p class="mt-3 text-muted-foreground">From quick downtown hops to multi-day highway trips, our fleet is ready around the clock.</p>
                </div>

                <div class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    <article class="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm transition-shadow hover:shadow-md">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/15 text-primary">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/></svg>
                        </div>
                        <h3 class="mt-4 font-semibold">Airport Transfers</h3>
                        <p class="mt-2 text-sm text-muted-foreground">Punctual pickups and drop-offs with flight delay tracking and meet-and-greet service.</p>
                    </article>

                    <article class="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm transition-shadow hover:shadow-md">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/15 text-primary">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        </div>
                        <h3 class="mt-4 font-semibold">City &amp; Local Rides</h3>
                        <p class="mt-2 text-sm text-muted-foreground">Fast point-to-point rides across the city for meetings, shopping, or daily commutes.</p>
                    </article>

                    <article class="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm transition-shadow hover:shadow-md">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/15 text-primary">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>
                        </div>
                        <h3 class="mt-4 font-semibold">Outstation Trips</h3>
                        <p class="mt-2 text-sm text-muted-foreground">Comfortable one-way and round-trip intercity cabs with experienced highway drivers.</p>
                    </article>

                    <article class="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm transition-shadow hover:shadow-md">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/15 text-primary">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        </div>
                        <h3 class="mt-4 font-semibold">Hourly Rentals</h3>
                        <p class="mt-2 text-sm text-muted-foreground">Flexible chauffeur-driven packages for weddings, events, corporate guests, and tours.</p>
                    </article>
                </div>
            </div>
        </section>

        {{-- Fleet & Pricing --}}
        <section id="fleet" class="border-y border-border bg-muted/40 py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div class="max-w-2xl">
                        <p class="text-xs font-semibold uppercase tracking-wider text-primary">Fleet &amp; Transparent Pricing</p>
                        <h2 class="mt-2 text-3xl font-bold tracking-tight text-foreground sm:text-4xl">Choose the right ride for your trip</h2>
                    </div>
                    <p class="text-sm text-muted-foreground">All fares shown are base + per-km rates.</p>
                </div>

                <div class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @forelse ($vehicleTypes as $vehicle)
                        <div class="flex flex-col rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h3 class="text-lg font-bold">{{ $vehicle->name }}</h3>
                                    <p class="mt-1 text-xs text-muted-foreground">{{ $vehicle->capacity }} Passengers &bull; {{ $vehicle->luggage_capacity }} Bags</p>
                                </div>
                                <span class="rounded-md bg-secondary px-2 py-1 text-xs font-semibold text-secondary-foreground">AC</span>
                            </div>

                            <p class="mt-4 text-sm text-muted-foreground">{{ $vehicle->description }}</p>

                            <div class="mt-5 flex items-baseline gap-1.5 border-y border-border py-4">
                                <span class="text-2xl font-bold text-foreground">&#8377;{{ number_format((float) $vehicle->base_fare, 0) }}</span>
                                <span class="text-xs text-muted-foreground">base + &#8377;{{ number_format((float) $vehicle->per_km_rate, 0) }}/km</span>
                            </div>

                            @if (is_array($vehicle->features) && count($vehicle->features) > 0)
                                <ul class="mt-4 flex flex-wrap gap-1.5">
                                    @foreach ($vehicle->features as $feature)
                                        <li class="rounded-md border border-border bg-background px-2 py-0.5 text-xs text-muted-foreground">{{ $feature }}</li>
                                    @endforeach
                                </ul>
                            @endif

                            <button
                                type="button"
                                data-select-vehicle="{{ $vehicle->id }}"
                                class="mt-6 inline-flex h-9 w-full items-center justify-center rounded-md border border-input bg-background px-4 text-sm font-medium text-foreground transition-colors hover:bg-primary hover:text-primary-foreground"
                            >
                                Select {{ $vehicle->name }}
                            </button>
                        </div>
                    @empty
                        <div class="col-span-full rounded-xl border border-dashed border-border bg-card p-10 text-center text-muted-foreground">
                            Fleet details will appear here once database migrations and seeders have been run.
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Track Booking --}}
        <section id="track" class="py-16 sm:py-20">
            <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                <div class="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm sm:p-8">
                    <div class="text-center">
                        <p class="text-xs font-semibold uppercase tracking-wider text-primary">Live Status</p>
                        <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">Track Your Booking</h2>
                        <p class="mt-2 text-sm text-muted-foreground">Enter your booking code (for example, <code class="rounded bg-muted px-1.5 py-0.5 font-mono text-xs text-foreground">SAI-XXXXXX</code>) to view driver assignment and trip status.</p>
                    </div>

                    <form id="track-form" class="mt-6 flex flex-col gap-3 sm:flex-row">
                        <input
                            id="booking_code_input"
                            type="text"
                            required
                            placeholder="Enter booking code (e.g. SAI-123456)"
                            class="h-10 flex-1 rounded-md border border-input bg-background px-3 text-sm uppercase text-foreground placeholder:normal-case placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        />
                        <button
                            id="track-submit"
                            type="submit"
                            class="inline-flex h-10 items-center justify-center rounded-md bg-primary px-6 text-sm font-semibold text-primary-foreground shadow-sm transition-opacity hover:opacity-90"
                        >
                            Track Ride
                        </button>
                    </form>

                    <div id="track-result" class="mt-6 hidden"></div>
                </div>
            </div>
        </section>

        {{-- How It Works --}}
        <section id="how-it-works" class="border-t border-border bg-muted/40 py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-xs font-semibold uppercase tracking-wider text-primary">How It Works</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-foreground sm:text-4xl">Booked in under a minute</h2>
                </div>

                <div class="mt-12 grid grid-cols-1 gap-8 md:grid-cols-3">
                    <div class="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm">
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-primary text-sm font-bold text-primary-foreground">1</span>
                        <h3 class="mt-4 text-lg font-semibold">Enter Trip Details</h3>
                        <p class="mt-2 text-sm text-muted-foreground">Share pickup, drop-off, travel time, and choose the vehicle class that fits your group.</p>
                    </div>
                    <div class="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm">
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-primary text-sm font-bold text-primary-foreground">2</span>
                        <h3 class="mt-4 text-lg font-semibold">Get Instant Code</h3>
                        <p class="mt-2 text-sm text-muted-foreground">Receive your estimated fare and unique booking reference immediately upon submission.</p>
                    </div>
                    <div class="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm">
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-primary text-sm font-bold text-primary-foreground">3</span>
                        <h3 class="mt-4 text-lg font-semibold">Enjoy the Ride</h3>
                        <p class="mt-2 text-sm text-muted-foreground">Track driver assignment anytime and travel comfortably with our verified chauffeurs.</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- Footer --}}
    <footer class="border-t border-border bg-card py-10 text-card-foreground">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 text-sm text-muted-foreground sm:flex-row sm:px-6 lg:px-8">
            <p>&copy; {{ date('Y') }} {{ config('app.name', 'Sai Taxi Services') }}. All rights reserved.</p>
            <div class="flex items-center gap-5">
                <a href="#book" class="transition-colors hover:text-foreground">Book</a>
                <a href="#fleet" class="transition-colors hover:text-foreground">Fleet</a>
                <a href="#track" class="transition-colors hover:text-foreground">Track</a>
                <a href="{{ route('admin') }}" class="font-medium text-foreground transition-colors hover:text-primary">Admin Login</a>
            </div>
        </div>
    </footer>
</body>
</html>
