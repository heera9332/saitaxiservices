<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Sai Taxi Services — Reliable 24/7 one-way, round-trip, local hourly cabs and curated tour packages with transparent fares.">
    <title>{{ config('app.name', 'Sai Taxi Services') }} — Reliable 24/7 Taxi &amp; Tour Booking</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

    @viteReactRefresh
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
                <a href="#fleet" class="transition-colors hover:text-foreground">Fleet &amp; Rates</a>
                <a href="#tours" class="transition-colors hover:text-foreground">Tour Packages</a>
                <a href="#track" class="transition-colors hover:text-foreground">Track Ride</a>
                <a href="#guides" class="transition-colors hover:text-foreground">Routes &amp; Blog</a>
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
                    Book a Cab
                </a>
            </div>
        </div>
    </header>

    <main>
        {{-- Hero & Quick Booking --}}
        <section id="book" class="relative overflow-hidden border-b border-border bg-secondary/50 py-14 sm:py-20">
            <div class="mx-auto grid max-w-7xl grid-cols-1 items-start gap-12 px-4 sm:px-6 lg:grid-cols-12 lg:px-8">
                <div class="lg:col-span-5 lg:pt-6">
                    <span class="inline-flex items-center gap-2 rounded-full border border-border bg-card px-3 py-1 text-xs font-medium text-muted-foreground shadow-sm">
                        <span class="h-2 w-2 rounded-full bg-primary"></span>
                        One-Way &bull; Round Trip &bull; Local Hourly
                    </span>

                    <h1 class="mt-6 text-4xl font-extrabold tracking-tight text-foreground sm:text-5xl">
                        Trusted Cabs &amp; Tour Packages, Ready 24/7.
                    </h1>

                    <p class="mt-5 text-base leading-relaxed text-muted-foreground">
                        Instant fare estimates for hatchbacks, sedans, Ertiga SUVs, and Innova Crystas. Pay on arrival or online with verified chauffeurs and live booking tracking.
                    </p>

                    <div class="mt-8 grid grid-cols-2 gap-4">
                        <div class="rounded-xl border border-border bg-card p-4 shadow-sm">
                            <p class="text-2xl font-bold text-foreground">24/7</p>
                            <p class="mt-1 text-xs text-muted-foreground">Dispatch &amp; Support</p>
                        </div>
                        <div class="rounded-xl border border-border bg-card p-4 shadow-sm">
                            <p class="text-2xl font-bold text-foreground">4.9/5</p>
                            <p class="mt-1 text-xs text-muted-foreground">Customer Rating</p>
                        </div>
                    </div>

                    <div class="mt-8 flex flex-wrap items-center gap-4 text-sm text-muted-foreground">
                        <a href="tel:+919800000000" class="inline-flex items-center gap-2 font-medium text-foreground hover:text-primary">
                            <svg class="h-4 w-4 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                            </svg>
                            +91 98000 00000
                        </a>
                        <span>&bull;</span>
                        <span>Zero hidden charges</span>
                    </div>
                </div>

                <div class="lg:col-span-7">
                    <div class="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-lg sm:p-7">
                        <div class="mb-5 flex items-center justify-between gap-3">
                            <h2 id="booking-title" tabindex="-1" class="text-xl font-bold tracking-tight">Book Your Ride</h2>
                            <span id="booking-step" class="shrink-0 text-xs font-medium text-muted-foreground">Step 1 of 2</span>
                        </div>
                        <form id="booking-form" data-maps-key="{{ config('services.google_maps.browser_key') }}" class="space-y-4" method="post" action="{{ route('api.public.bookings.store') }}">
                            <input type="hidden" id="trip_type" name="trip_type" value="round_trip" />
                            <fieldset id="trip-details" class="min-w-0 space-y-4">
                                <div class="flex w-fit max-w-full items-center gap-0.5 rounded-lg border bg-muted p-0.5 text-xs font-medium" role="tablist" aria-label="Trip type">
                                    @foreach (['local' => 'Local', 'one_way' => 'One Way', 'round_trip' => 'Round Trip'] as $type => $label)
                                        <button type="button" role="tab" id="trip-{{ $type }}" data-trip-tab="{{ $type }}"
                                            aria-controls="trip-panel" tabindex="{{ $type === 'round_trip' ? '0' : '-1' }}"
                                            aria-selected="{{ $type === 'round_trip' ? 'true' : 'false' }}"
                                            class="min-h-8 cursor-pointer rounded-md px-2 text-muted-foreground transition-colors hover:bg-background sm:px-3 focus-visible:ring-2 focus-visible:ring-ring aria-selected:bg-primary aria-selected:text-primary-foreground aria-selected:shadow-sm aria-selected:hover:bg-primary">
                                            {{ $label }}
                                        </button>
                                    @endforeach
                                </div>

                                <div id="trip-panel" role="tabpanel" aria-labelledby="trip-round_trip" class="space-y-4">
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                        <div>
                                            <label for="name" class="mb-1.5 block text-xs font-medium text-foreground">Full Name *</label>
                                            <input id="name" name="name" autocomplete="name" type="text" required placeholder="Rahul Sharma" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                                        </div>
                                        <div>
                                            <label for="phone" class="mb-1.5 block text-xs font-medium text-foreground">Phone Number *</label>
                                            <input id="phone" name="phone" type="tel" autocomplete="tel" required placeholder="+91 98765 43210" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                                        </div>
                                        <div>
                                            <label for="email" class="mb-1.5 block text-xs font-medium text-foreground">Email *</label>
                                            <input id="email" name="email" type="email" required autocomplete="email" placeholder="rahul@example.com" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div>
                                            <label for="pickup_location" class="mb-1.5 block text-xs font-medium text-foreground">Pickup Location *</label>
                                            <input id="pickup_location" name="pickup_location" type="text" required placeholder="Delhi Airport T3" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                                        </div>
                                        <div>
                                            <label for="drop_location" class="mb-1.5 block text-xs font-medium text-foreground">Drop Location *</label>
                                            <input id="drop_location" name="drop_location" type="text" required placeholder="Vrindavan Prem Mandir" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                                        </div>
                                    </div>

                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <label class="grid min-w-0 gap-1.5 text-xs font-medium">
                                            Pickup date &amp; time (IST) *
                                            <input id="pickup_at" name="pickup_at" required type="datetime-local" class="h-10 min-w-0 rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring" />
                                        </label>
                                        <label id="return-wrap" class="grid min-w-0 gap-1.5 text-xs font-medium">
                                            Return date &amp; time (IST) *
                                            <input id="return_at" name="return_at" required type="datetime-local" class="h-10 min-w-0 rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring" />
                                        </label>
                                        <div id="duration-wrap" class="hidden">
                                            <label for="duration_hours" class="mb-1.5 block text-xs font-medium text-foreground">Hours (Local)</label>
                                            <input id="duration_hours" name="duration_hours" type="number" min="1" max="72" step="0.5" value="4" list="suggested-hours" disabled required class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                                            <datalist id="suggested-hours">
                                                @foreach ([2, 4, 6, 8, 10, 12] as $hours)
                                                    <option value="{{ $hours }}">{{ $hours }} hours</option>
                                                @endforeach
                                            </datalist>
                                        </div>
                                    </div>
                                </div>
                            </fieldset>
                            <fieldset id="trip-review" disabled class="hidden min-w-0 space-y-4">
                                <div class="rounded-lg bg-muted p-4 text-sm">
                                    <p id="review-route" class="font-semibold break-words"></p>
                                    <p id="review-schedule" class="mt-1 text-muted-foreground"></p>
                                    <p id="review-contact" class="mt-1 break-words"></p>
                                    <button type="button" id="edit-trip" class="mt-3 font-medium underline underline-offset-4">Edit trip details</button>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div id="distance-wrap">
                                        <label for="distance_km" class="mb-1.5 block text-xs font-medium text-foreground">Estimated one-way distance (km) *</label>
                                        <input id="distance_km" name="distance_km" type="number" min="1" max="5000" step="0.01" required aria-describedby="distance-status" placeholder="Enter distance in km" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                                        <p id="distance-status" role="status" class="mt-1 text-xs text-muted-foreground"></p>
                                    </div>
                                    <div>
                                        <label for="payment_method" class="mb-1.5 block text-xs font-medium text-foreground">Payment</label>
                                        <select id="payment_method" name="payment_method" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                            <option value="cod">Pay to Driver (COD)</option>
                                            <option value="pay_now">Online payment preferred</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label for="car_id" class="mb-1.5 block text-xs font-medium text-foreground">Select Car *</label>
                                        <select id="car_id" name="car_id" required class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                            @forelse ($cars as $car)
                                                <option
                                                    value="{{ $car->id }}"
                                                    data-one-way="{{ $car->oneWayRate() }}"
                                                    data-round-trip="{{ $car->roundTripRate() }}"
                                                    data-hourly="{{ $car->hourlyRate() }}"
                                                    data-base-fare="{{ (float) $car->base_fare > 0 ? $car->base_fare : 300 }}"
                                                >
                                                    {{ $car->car_name }} ({{ $car->passengers }} seats)
                                                </option>
                                            @empty
                                                <option value="">No cars configured yet</option>
                                            @endforelse
                                        </select>
                                    </div>
                                    <div>
                                        <label for="disability_status" class="mb-1.5 block text-xs font-medium text-foreground">Special Mobility Assistance?</label>
                                        <select id="disability_status" name="disability_status" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                            <option value="No">No</option>
                                            <option value="Yes">Yes (wheelchair / assistance needed)</option>
                                        </select>
                                    </div>
                                </div>

                                <div id="disability-note-wrap" class="hidden">
                                    <label for="disability_note" class="mb-1.5 block text-xs font-medium text-foreground">Assistance Details</label>
                                    <input id="disability_note" name="disability_note" type="text" placeholder="Folding wheelchair, senior citizen boarding help..." class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                                </div>

                                <div>
                                    <label for="note" class="mb-1.5 block text-xs font-medium text-foreground">Notes (optional)</label>
                                    <input id="note" name="note" type="text" placeholder="Flight number, extra luggage, landmark..." class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                                </div>

                                <div class="flex items-center justify-between rounded-lg border border-border bg-muted/60 px-4 py-3">
                                    <div>
                                        <p class="text-xs font-medium text-muted-foreground">Estimated Total Fare</p>
                                        <p id="fare-breakdown" class="text-[11px] text-muted-foreground">Choose car &amp; trip details</p>
                                    </div>
                                    <p id="estimated-fare" class="text-2xl font-bold tracking-tight text-foreground">&#8377;0</p>
                                </div>
                            </fieldset>
                            <div id="booking-feedback" class="hidden rounded-lg border p-3 text-sm" role="status"></div>

                            <button
                                id="booking-submit"
                                type="submit"
                                class="inline-flex h-11 w-full items-center justify-center rounded-md bg-primary px-6 text-sm font-semibold text-primary-foreground shadow-sm transition-opacity hover:opacity-90 disabled:pointer-events-none disabled:opacity-50"
                            >
                                Review Booking →
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        {{-- Fleet & Pricing --}}
        <section id="fleet" class="py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div class="max-w-2xl">
                        <p class="text-xs font-semibold uppercase tracking-wider text-primary">Our Fleet</p>
                        <h2 class="mt-2 text-3xl font-bold tracking-tight text-foreground sm:text-4xl">Cars &amp; Transparent Pricing</h2>
                    </div>
                    <p class="text-sm text-muted-foreground">One-way, round-trip, and hourly rates.</p>
                </div>

                <div class="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @forelse ($cars as $car)
                        <article class="flex flex-col overflow-hidden rounded-xl border border-border bg-card text-card-foreground shadow-sm">
                            <div class="relative flex aspect-[2/1] items-center justify-center bg-muted/60">
                                @if ($car->car_image)
                                    <img src="{{ $car->car_image }}" alt="{{ $car->car_name }}" loading="lazy" class="absolute inset-0 size-full object-contain p-3" />
                                @else
                                    <svg aria-hidden="true" class="h-16 w-28 text-muted-foreground/50" viewBox="0 0 112 64" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round">
                                        <path d="M15 47H6V32l16-5 14-16h38l16 16 15 5v15H96M35 47h41M23 27h67M55 11v16"/>
                                        <circle cx="25" cy="47" r="10"/><circle cx="86" cy="47" r="10"/>
                                    </svg>
                                @endif
                                @if ($car->is_featured)
                                    <span class="absolute top-3 left-3 rounded-md bg-primary px-2 py-1 text-xs font-medium text-primary-foreground">Featured</span>
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col gap-4 p-5">
                                <div>
                                    <h3 class="text-lg font-bold">{{ $car->car_name }}</h3>
                                    <p class="text-xs text-muted-foreground">{{ $car->car_model }}</p>
                                </div>
                                <div class="flex flex-wrap gap-1.5 text-xs font-medium">
                                    <span class="rounded-md border px-2 py-1">Round ₹{{ $car->roundTripRate() }}/km</span>
                                    <span class="rounded-md bg-primary/10 px-2 py-1 text-primary">One-way ₹{{ $car->oneWayRate() }}/km</span>
                                    <span class="rounded-md bg-secondary px-2 py-1 text-secondary-foreground">Local ₹{{ $car->hourlyRate() }}/hr</span>
                                </div>
                                <ul class="grid grid-cols-2 gap-2 text-sm">
                                    <li>{{ $car->passengers }} seats</li>
                                    <li>{{ $car->bags }} bags</li>
                                    @foreach ([$car->transmission_type, $car->fuel_type, $car->ac_type] as $detail)
                                        @if ($detail)
                                            <li>{{ $detail }}</li>
                                        @endif
                                    @endforeach
                                </ul>
                                @if ($car->description)
                                    <p class="text-sm text-muted-foreground">{{ $car->description }}</p>
                                @endif
                                <div class="mt-auto border-t pt-3">
                                    <p class="mb-3 text-xs text-muted-foreground">Minimum fare ₹{{ $car->base_fare > 0 ? (float) $car->base_fare : 300 }}</p>
                                    <div class="flex gap-2">
                                        <button type="button" data-select-car="{{ $car->id }}" aria-label="Book {{ $car->car_name }}" class="h-10 flex-1 rounded-md bg-primary text-sm font-medium text-primary-foreground hover:opacity-90">Book car</button>
                                        <a href="https://wa.me/919800000000?text={{ rawurlencode('I would like to enquire about the '.$car->car_name) }}" target="_blank" rel="noopener noreferrer" class="inline-flex h-10 items-center rounded-md border px-3 text-sm font-medium hover:bg-muted">WhatsApp</a>
                                    </div>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="col-span-full rounded-xl border border-dashed border-border bg-card p-10 text-center text-muted-foreground">
                            Cars will appear here after running migrations and seeders on your MySQL database.
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Tour Packages --}}
        <section id="tours" class="border-y border-border bg-muted/40 py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-wider text-primary">Tour Packages</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-foreground sm:text-4xl">Curated Pilgrimage &amp; Sightseeing Tours</h2>
                </div>

                <div class="mt-10 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @forelse ($tourPackages as $package)
                        <article class="flex flex-col rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm">
                            <div class="flex items-center justify-between gap-2 text-xs text-muted-foreground">
                                <span class="rounded-md bg-primary/15 px-2 py-0.5 font-semibold text-primary">{{ $package->duration ?? 'Flexible' }}</span>
                                <span>{{ $package->location }}</span>
                            </div>
                            <h3 class="mt-3 text-lg font-bold">{{ $package->title }}</h3>
                            @if ($package->itineraries->isNotEmpty())
                                <ul class="mt-3 space-y-1.5 text-sm text-muted-foreground">
                                    @foreach ($package->itineraries->take(3) as $day)
                                        <li><span class="font-medium text-foreground">Day {{ $day->day_number }}:</span> {{ $day->title }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            @if ($package->inclusions->isNotEmpty())
                                <div class="mt-4 flex flex-wrap gap-1.5">
                                    @foreach ($package->inclusions->take(3) as $inc)
                                        <span class="rounded-md border border-border bg-background px-2 py-0.5 text-xs text-muted-foreground">{{ $inc->item }}</span>
                                    @endforeach
                                </div>
                            @endif
                            <a href="#book" class="mt-5 inline-flex h-9 items-center justify-center rounded-md bg-secondary px-4 text-sm font-medium text-secondary-foreground transition-colors hover:bg-primary hover:text-primary-foreground">
                                Enquire Now
                            </a>
                        </article>
                    @empty
                        <div class="col-span-full rounded-xl border border-dashed border-border bg-card p-8 text-center text-sm text-muted-foreground">
                            Tour packages added from the Admin Panel will appear here.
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
                        <p class="mt-2 text-sm text-muted-foreground">Enter your booking number (e.g. <code class="rounded bg-muted px-1.5 py-0.5 font-mono text-xs text-foreground">SAI-100001</code>).</p>
                    </div>

                    <form id="track-form" class="mt-6 flex flex-col gap-3 sm:flex-row">
                        <input
                            id="booking_no_input"
                            type="text"
                            required
                            placeholder="Enter booking number"
                            class="h-10 flex-1 rounded-md border border-input bg-background px-3 text-sm uppercase placeholder:normal-case placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        />
                        <button id="track-submit" type="submit" class="inline-flex h-10 items-center justify-center rounded-md bg-primary px-6 text-sm font-semibold text-primary-foreground shadow-sm transition-opacity hover:opacity-90">
                            Track Ride
                        </button>
                    </form>

                    <div id="track-result" class="mt-6 hidden"></div>
                </div>
            </div>
        </section>

        {{-- Blog / Routes --}}
        <section id="guides" class="border-t border-border bg-muted/40 py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-wider text-primary">Popular Routes &amp; Guides</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-foreground sm:text-4xl">Explore Our Service Areas</h2>
                </div>

                <div class="mt-10 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @forelse ($posts as $post)
                        <article class="flex flex-col rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm">
                            @if ($post->category)
                                <span class="w-fit rounded-md bg-secondary px-2 py-0.5 text-xs font-medium text-secondary-foreground">{{ $post->category->name }}</span>
                            @endif
                            <h3 class="mt-3 text-lg font-bold">{{ $post->title }}</h3>
                            <p class="mt-2 text-sm text-muted-foreground">{{ $post->excerpt }}</p>
                            <a href="#book" class="mt-4 text-sm font-semibold text-primary hover:underline">Book this route &rarr;</a>
                        </article>
                    @empty
                        <div class="col-span-full rounded-xl border border-dashed border-border bg-card p-8 text-center text-sm text-muted-foreground">
                            Published routes and blog posts will appear here.
                        </div>
                    @endforelse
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
                <a href="#tours" class="transition-colors hover:text-foreground">Tours</a>
                <a href="#track" class="transition-colors hover:text-foreground">Track</a>
                <a href="{{ route('admin') }}" class="font-medium text-foreground transition-colors hover:text-primary">Admin Login</a>
            </div>
        </div>
    </footer>
</body>
</html>
