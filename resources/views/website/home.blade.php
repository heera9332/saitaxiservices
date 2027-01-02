@extends('website.layout')

@php
    $company = \App\Support\CompanySettings::get();
    $brandName = $company['name'] ?: config('app.name', 'Sai Taxi Service');
    $whatsappHref = 'https://wa.me/'.preg_replace('/\D+/', '', (string) $company['whatsapp']).'?text='.rawurlencode('Hello '.$brandName.', I would like to book a taxi.');
@endphp

@section('content')
    <main>
        {{-- Hero Section + Booking Form (Step 1 -> Checkout flow unchanged) --}}
        <section id="book" class="relative overflow-hidden bg-[#111827] py-14 text-white sm:py-20">
            <img
                src="{{ asset('images/hero-taxi.jpg') }}"
                alt="Premium SUV taxi on an Indian expressway"
                class="absolute inset-0 h-full w-full object-cover object-center opacity-35"
                loading="eager"
                fetchpriority="high"
            />
            <div class="absolute inset-0 bg-gradient-to-r from-[#111827]/95 via-[#111827]/80 to-[#111827]/60"></div>

            <div class="relative mx-auto grid max-w-7xl grid-cols-1 items-center gap-10 px-4 sm:px-6 lg:grid-cols-12 lg:gap-12 lg:px-8">
                <div class="lg:col-span-6">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-1 text-xs font-medium text-white backdrop-blur-sm">
                        <span class="h-2 w-2 rounded-full bg-primary"></span>
                        Local &bull; One Way &bull; Round Trip &bull; Airport Transfers
                    </span>

                    <h1 class="mt-6 text-4xl font-extrabold leading-tight tracking-tight text-white sm:text-5xl lg:text-6xl">
                        Your Journey, Our Responsibility.
                    </h1>

                    <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-200 sm:text-lg">
                        {{ $company['tagline'] }}
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <a
                            href="#pickup_location"
                            class="inline-flex h-11 items-center justify-center rounded-lg bg-primary px-6 text-sm font-semibold text-primary-foreground shadow-sm transition-opacity hover:opacity-90"
                        >
                            Book Your Ride
                        </a>
                        <a
                            href="tel:{{ $company['phone_href'] }}"
                            class="inline-flex h-11 items-center justify-center gap-2 rounded-lg border border-white/30 bg-white/10 px-6 text-sm font-semibold text-white backdrop-blur-sm transition-colors hover:bg-white/20"
                        >
                            <svg class="h-4 w-4 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                            </svg>
                            Call Now
                        </a>
                    </div>

                    <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-medium text-slate-300">
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="h-4 w-4 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                            Verified Chauffeurs
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="h-4 w-4 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                            Transparent Fares
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="h-4 w-4 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                            COD &amp; Razorpay Checkout
                        </span>
                    </div>
                </div>

                {{-- Booking Form Card (Step 1 only -> /checkout) --}}
                <div class="lg:col-span-6">
                    <div class="rounded-xl border border-border bg-card p-6 text-card-foreground shadow-xl sm:p-7">
                        <div class="mb-5">
                            <h2 id="booking-title" tabindex="-1" class="text-xl font-bold tracking-tight">Book Your Ride</h2>
                            <p class="mt-1 text-xs text-muted-foreground">Enter your trip details to view cars &amp; fare at checkout.</p>
                        </div>
                        <form id="booking-form" data-maps-key="{{ config('services.google_maps.browser_key') }}" class="space-y-4" method="get" action="{{ route('checkout.show') }}">
                            <input type="hidden" id="trip_type" name="trip_type" value="round_trip" />
                            <input type="hidden" id="car_id" name="car_id" value="" />
                            <input type="hidden" id="distance_km" name="distance_km" value="" />
                            <fieldset id="trip-details" class="min-w-0 space-y-4">
                                <div class="flex w-fit max-w-full items-center gap-0.5 rounded-lg border bg-muted p-0.5 text-xs font-medium" role="tablist" aria-label="Trip type">
                                    @foreach (['local' => 'Local', 'one_way' => 'One Way', 'round_trip' => 'Round Trip'] as $type => $label)
                                        <button type="button" role="tab" id="trip-{{ $type }}" data-trip-tab="{{ $type }}"
                                            aria-controls="trip-panel" tabindex="{{ $type === 'round_trip' ? '0' : '-1' }}"
                                            aria-selected="{{ $type === 'round_trip' ? 'true' : 'false' }}"
                                            class="min-h-8 cursor-pointer rounded-md px-3 text-muted-foreground transition-colors hover:bg-background focus-visible:ring-2 focus-visible:ring-ring aria-selected:bg-primary aria-selected:text-primary-foreground aria-selected:shadow-sm aria-selected:hover:bg-primary">
                                            {{ $label }}
                                        </button>
                                    @endforeach
                                </div>

                                <div id="trip-panel" role="tabpanel" aria-labelledby="trip-round_trip" class="space-y-4">
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div>
                                            <label for="pickup_location" class="mb-1.5 block text-xs font-medium text-foreground">Pickup Location *</label>
                                            <input id="pickup_location" name="pickup_location" type="text" required placeholder="Delhi Airport T3" class="h-10 w-full rounded-lg border border-input bg-background px-3 text-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                                        </div>
                                        <div>
                                            <label for="drop_location" class="mb-1.5 block text-xs font-medium text-foreground">Drop Location *</label>
                                            <input id="drop_location" name="drop_location" type="text" required placeholder="Vrindavan Prem Mandir" class="h-10 w-full rounded-lg border border-input bg-background px-3 text-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                                        </div>
                                    </div>

                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <label class="grid min-w-0 gap-1.5 text-xs font-medium">
                                            Pickup date &amp; time (IST) *
                                            <input id="pickup_at" name="pickup_at" required type="datetime-local" class="h-10 min-w-0 rounded-lg border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring" />
                                        </label>
                                        <label id="return-wrap" class="grid min-w-0 gap-1.5 text-xs font-medium">
                                            Return date &amp; time (IST) *
                                            <input id="return_at" name="return_at" required type="datetime-local" class="h-10 min-w-0 rounded-lg border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring" />
                                        </label>
                                        <div id="duration-wrap" class="hidden">
                                            <label for="duration_hours" class="mb-1.5 block text-xs font-medium text-foreground">Hours (Local)</label>
                                            <input id="duration_hours" name="duration_hours" type="number" min="1" max="72" step="0.5" value="4" list="suggested-hours" disabled required class="h-10 w-full rounded-lg border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                                            <datalist id="suggested-hours">
                                                @foreach ([2, 4, 6, 8, 10, 12] as $hours)
                                                    <option value="{{ $hours }}">{{ $hours }} hours</option>
                                                @endforeach
                                            </datalist>
                                        </div>
                                    </div>
                                </div>
                            </fieldset>
                            <div id="booking-feedback" class="hidden rounded-lg border p-3 text-sm" role="status"></div>

                            <button
                                id="booking-submit"
                                type="submit"
                                class="inline-flex h-11 w-full items-center justify-center rounded-lg bg-primary px-6 text-sm font-semibold text-primary-foreground shadow-sm transition-opacity hover:opacity-90 disabled:pointer-events-none disabled:opacity-50"
                            >
                                Continue to Checkout →
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        {{-- Our Services --}}
        <section id="services" class="bg-muted/50 py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-wider text-primary">Our Services</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-foreground sm:text-4xl">Every Ride, Covered Comfortably</h2>
                    <p class="mt-3 text-sm leading-relaxed text-muted-foreground sm:text-base">
                        From quick city trips to highway outstation journeys, airport pickups, and family events.
                    </p>
                </div>

                <div class="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($company['services'] as $service)
                        <article class="flex flex-col rounded-xl border border-border bg-card p-6 text-card-foreground transition-colors hover:border-primary/50">
                            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/15 text-primary">
                                @switch($service['icon'])
                                    @case('map-pin')
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                        @break
                                    @case('route')
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="6" cy="19" r="3"/><path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"/><circle cx="18" cy="5" r="3"/></svg>
                                        @break
                                    @case('plane')
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/></svg>
                                        @break
                                    @case('arrow-right')
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                                        @break
                                    @case('briefcase')
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="14" x="2" y="7" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                                        @break
                                    @case('sparkles')
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"/></svg>
                                        @break
                                    @case('clock')
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                        @break
                                    @default
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
                                @endswitch
                            </span>
                            <h3 class="mt-4 text-base font-bold">{{ $service['title'] }}</h3>
                            <p class="mt-2 flex-1 text-sm leading-relaxed text-muted-foreground">{{ $service['description'] }}</p>
                            <button
                                type="button"
                                data-prefill-trip="{{ $service['trip_type'] }}"
                                class="mt-4 w-fit text-sm font-semibold text-primary hover:underline"
                            >
                                Book Now &rarr;
                            </button>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Our Fleet --}}
        <section id="fleet" class="py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div class="max-w-2xl">
                        <p class="text-xs font-semibold uppercase tracking-wider text-primary">Our Fleet</p>
                        <h2 class="mt-2 text-3xl font-bold tracking-tight text-foreground sm:text-4xl">Cars &amp; Transparent Pricing</h2>
                    </div>
                    <p class="text-sm text-muted-foreground">Hatchbacks, Sedans, SUVs &amp; Tempo Travellers.</p>
                </div>

                <div class="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @forelse ($cars as $car)
                        <article class="flex flex-col overflow-hidden rounded-xl border border-border bg-card text-card-foreground transition-colors hover:border-primary/50">
                            <div class="relative flex aspect-[2/1] items-center justify-center bg-muted/60">
                                @if ($car->car_image)
                                    <img src="{{ $car->car_image }}" alt="{{ $car->car_name }}" loading="lazy" class="absolute inset-0 h-full w-full object-contain p-3" />
                                @else
                                    <svg aria-hidden="true" class="h-16 w-28 text-muted-foreground/50" viewBox="0 0 112 64" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round">
                                        <path d="M15 47H6V32l16-5 14-16h38l16 16 15 5v15H96M35 47h41M23 27h67M55 11v16"/>
                                        <circle cx="25" cy="47" r="10"/><circle cx="86" cy="47" r="10"/>
                                    </svg>
                                @endif
                                @if ($car->is_featured)
                                    <span class="absolute top-3 left-3 rounded-md bg-primary px-2 py-0.5 text-xs font-semibold text-primary-foreground">Featured</span>
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col gap-4 p-5">
                                <div>
                                    <h3 class="text-lg font-bold">{{ $car->car_name }}</h3>
                                    @if ($car->car_model)
                                        <p class="text-xs text-muted-foreground">{{ $car->car_model }}</p>
                                    @endif
                                </div>

                                <div class="flex flex-wrap gap-2 text-xs text-muted-foreground">
                                    <span>{{ $car->passengers }} Seats</span>
                                    <span>&bull;</span>
                                    <span>{{ $car->bags }} Bags</span>
                                    @if ($car->ac_type)
                                        <span>&bull;</span>
                                        <span>{{ $car->ac_type }}</span>
                                    @endif
                                </div>

                                <div class="mt-auto flex flex-wrap gap-1.5 text-xs font-medium">
                                    <span class="rounded-md border px-2 py-1">Round ₹{{ $car->roundTripRate() }}/km</span>
                                    <span class="rounded-md bg-primary/15 px-2 py-1 text-foreground">One-way ₹{{ $car->oneWayRate() }}/km</span>
                                    <span class="rounded-md border px-2 py-1">Local ₹{{ $car->hourlyRate() }}/hr</span>
                                </div>

                                <button
                                    type="button"
                                    data-select-car="{{ $car->id }}"
                                    class="inline-flex h-10 w-full items-center justify-center rounded-lg bg-primary px-4 text-sm font-semibold text-primary-foreground transition-opacity hover:opacity-90"
                                >
                                    Book Now
                                </button>
                            </div>
                        </article>
                    @empty
                        <div class="col-span-full rounded-xl border border-dashed border-border bg-card p-10 text-center text-muted-foreground">
                            Vehicles added from the Admin Panel will appear here.
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Popular Routes --}}
        <section id="routes" class="bg-muted/50 py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-wider text-primary">Popular Routes</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-foreground sm:text-4xl">Frequently Booked Outstation Routes</h2>
                    <p class="mt-3 text-sm text-muted-foreground">Select a route to pre-fill your pickup and destination instantly.</p>
                </div>

                <div class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($company['routes'] as $route)
                        <article class="flex items-center justify-between gap-4 rounded-xl border border-border bg-card p-5 text-card-foreground transition-colors hover:border-primary/50">
                            <div class="min-w-0">
                                <h3 class="truncate text-base font-bold">{{ $route['from'] }} &rarr; {{ $route['to'] }}</h3>
                                <p class="mt-1 text-xs text-muted-foreground">
                                    {{ $route['distance'] }} &bull; {{ $route['duration'] }} &bull; {{ ucfirst(str_replace('_', ' ', $route['trip_type'])) }}
                                </p>
                            </div>
                            <button
                                type="button"
                                data-prefill-from="{{ $route['from'] }}"
                                data-prefill-to="{{ $route['to'] }}"
                                data-prefill-trip="{{ $route['trip_type'] }}"
                                class="inline-flex h-9 shrink-0 items-center justify-center rounded-lg border border-input bg-background px-3.5 text-xs font-semibold text-foreground transition-colors hover:bg-primary hover:text-primary-foreground"
                            >
                                Book Ride
                            </button>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Why Choose Us --}}
        <section id="why-us" class="py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-wider text-primary">Why Choose Us</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-foreground sm:text-4xl">Why Choose {{ $brandName }}?</h2>
                </div>

                <div class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($company['benefits'] as $benefit)
                        <div class="rounded-xl border border-border bg-card p-6 text-card-foreground">
                            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/15 text-primary">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/>
                                    <path d="m9 12 2 2 4-4"/>
                                </svg>
                            </span>
                            <h3 class="mt-4 text-base font-bold">{{ $benefit['title'] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-muted-foreground">{{ $benefit['description'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- How It Works --}}
        <section class="bg-muted/50 py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-wider text-primary">How It Works</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-foreground sm:text-4xl">Book in Three Simple Steps</h2>
                </div>

                <div class="mt-10 grid grid-cols-1 gap-6 md:grid-cols-3">
                    @foreach ([
                        ['step' => '01', 'title' => 'Book Your Ride', 'desc' => 'Select your trip type, pickup and drop-off locations, and travel date & time.'],
                        ['step' => '02', 'title' => 'Choose Your Vehicle', 'desc' => 'Pick the right hatchback, sedan, SUV, or Tempo Traveller and enter your contact details at checkout.'],
                        ['step' => '03', 'title' => 'Enjoy Your Journey', 'desc' => 'Confirm with Cash on Delivery or Razorpay and travel comfortably with a professional driver.'],
                    ] as $item)
                        <div class="rounded-xl border border-border bg-card p-6 text-card-foreground">
                            <span class="font-heading text-3xl font-extrabold text-primary">{{ $item['step'] }}</span>
                            <h3 class="mt-3 text-lg font-bold">{{ $item['title'] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-muted-foreground">{{ $item['desc'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- About Us --}}
        <section id="about" class="py-16 sm:py-20">
            <div class="mx-auto grid max-w-7xl grid-cols-1 items-center gap-10 px-4 sm:px-6 lg:grid-cols-2 lg:gap-14 lg:px-8">
                <div class="overflow-hidden rounded-xl border border-border bg-muted">
                    <img
                        src="{{ asset('images/about-taxi.jpg') }}"
                        alt="Professional {{ $brandName }} chauffeur beside a clean white sedan"
                        loading="lazy"
                        class="aspect-[4/3] w-full object-cover"
                    />
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-primary">About Us</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-foreground sm:text-4xl">Built on Reliability, Safety &amp; Hospitality</h2>
                    <p class="mt-4 text-sm leading-relaxed text-muted-foreground sm:text-base">
                        {{ $brandName }} provides dependable local rentals, airport transfers, and outstation taxi travel across {{ implode(', ', array_slice($company['locations'], 0, 4)) }} and beyond.
                    </p>
                    <p class="mt-3 text-sm leading-relaxed text-muted-foreground sm:text-base">
                        Every trip is handled by courteous, verified chauffeurs driving clean, comfortable, air-conditioned vehicles — with straightforward booking, transparent fare estimates, and responsive support before and during your journey.
                    </p>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="#book" class="inline-flex h-10 items-center justify-center rounded-lg bg-primary px-5 text-sm font-semibold text-primary-foreground hover:opacity-90">
                            Book Your Ride
                        </a>
                        <a href="tel:{{ $company['phone_href'] }}" class="inline-flex h-10 items-center justify-center rounded-lg border border-input bg-background px-5 text-sm font-semibold text-foreground hover:bg-muted">
                            Call {{ $company['phone'] }}
                        </a>
                    </div>
                </div>
            </div>
        </section>

        {{-- Tour Packages (Dynamic from DB) --}}
        @if ($tourPackages->isNotEmpty())
            <section id="tours" class="bg-muted/50 py-16 sm:py-20">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="max-w-2xl">
                        <p class="text-xs font-semibold uppercase tracking-wider text-primary">Tour Packages</p>
                        <h2 class="mt-2 text-3xl font-bold tracking-tight text-foreground sm:text-4xl">Curated Pilgrimage &amp; Sightseeing Tours</h2>
                    </div>

                    <div class="mt-10 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($tourPackages as $package)
                            <article class="flex flex-col rounded-xl border border-border bg-card p-6 text-card-foreground">
                                <div class="flex items-center justify-between gap-2 text-xs text-muted-foreground">
                                    <span class="rounded-md bg-primary/15 px-2 py-0.5 font-semibold text-foreground">{{ $package->duration ?? 'Flexible' }}</span>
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
                                <a href="#book" class="mt-5 inline-flex h-9 items-center justify-center rounded-lg bg-secondary px-4 text-sm font-medium text-secondary-foreground transition-colors hover:bg-primary hover:text-primary-foreground">
                                    Enquire Now
                                </a>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- Track Booking --}}
        <section id="track" class="py-16 sm:py-20">
            <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                <div class="rounded-xl border border-border bg-card p-6 text-card-foreground sm:p-8">
                    <div class="text-center">
                        <p class="text-xs font-semibold uppercase tracking-wider text-primary">Live Status</p>
                        <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">Track Your Booking</h2>
                        <p class="mt-2 text-sm text-muted-foreground">Enter your booking number (e.g. <code class="rounded bg-muted px-1.5 py-0.5 font-mono text-xs text-foreground">SAI-ABC123</code>).</p>
                    </div>

                    <form id="track-form" class="mt-6 flex flex-col gap-3 sm:flex-row">
                        <input
                            id="booking_no_input"
                            type="text"
                            required
                            placeholder="Enter booking number"
                            class="h-10 flex-1 rounded-lg border border-input bg-background px-3 text-sm uppercase placeholder:normal-case placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        />
                        <button id="track-submit" type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-primary px-6 text-sm font-semibold text-primary-foreground transition-opacity hover:opacity-90">
                            Track Ride
                        </button>
                    </form>

                    <div id="track-result" class="mt-6 hidden"></div>
                </div>
            </div>
        </section>

        {{-- Blog / Guides --}}
        <section id="guides" class="bg-muted/50 py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-wider text-primary">Travel Guides</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-foreground sm:text-4xl">Explore Our Service Areas</h2>
                </div>

                <div class="mt-10 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @forelse ($posts as $article)
                        <article class="flex flex-col rounded-xl border border-border bg-card p-6 text-card-foreground">
                            @if ($article->category)
                                <span class="w-fit rounded-md bg-secondary px-2 py-0.5 text-xs font-medium text-secondary-foreground">{{ $article->category->name }}</span>
                            @endif
                            <h3 class="mt-3 text-lg font-bold"><a class="hover:underline" href="{{ route('content.show', $article->slug) }}">{{ $article->title }}</a></h3>
                            <p class="mt-2 flex-1 text-sm text-muted-foreground">{{ $article->excerpt }}</p>
                            <a href="{{ route('content.show', $article->slug) }}" class="mt-4 text-sm font-semibold text-primary hover:underline">Read guide &rarr;</a>
                        </article>
                    @empty
                        <div class="col-span-full rounded-xl border border-dashed border-border bg-card p-8 text-center text-sm text-muted-foreground">
                            Published routes and travel guides will appear here.
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Customer Testimonials (No fabricated reviews) --}}
        <section class="py-16 sm:py-20">
            <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                <div class="rounded-xl border border-dashed border-border bg-card p-8 text-center text-card-foreground">
                    <p class="text-xs font-semibold uppercase tracking-wider text-primary">Customer Testimonials</p>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">Verified Customer Reviews</h2>
                    <p class="mx-auto mt-3 max-w-xl text-sm text-muted-foreground">
                        Travelled with {{ $brandName }} recently? Verified customer reviews will be featured here as feedback is collected — we never publish fabricated ratings or testimonials.
                    </p>
                </div>
            </div>
        </section>

        {{-- FAQ Accordion --}}
        <section id="faq" class="bg-muted/50 py-16 sm:py-20">
            <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                <div class="text-center">
                    <p class="text-xs font-semibold uppercase tracking-wider text-primary">FAQ</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-foreground sm:text-4xl">Frequently Asked Questions</h2>
                </div>

                <div class="mt-10 divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
                    @foreach ($company['faqs'] as $faq)
                        <details class="group p-5">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-semibold text-foreground sm:text-base">
                                <span>{{ $faq['question'] }}</span>
                                <svg class="h-4 w-4 shrink-0 text-muted-foreground transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m6 9 6 6 6-6"/>
                                </svg>
                            </summary>
                            <p class="mt-3 text-sm leading-relaxed text-muted-foreground">{{ $faq['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Call-to-Action Section --}}
        <section id="contact" class="border-b border-white/10 bg-[#111827] py-16 text-white sm:py-20">
            <div class="mx-auto max-w-4xl px-4 text-center sm:px-6 lg:px-8">
                <h2 class="text-3xl font-extrabold tracking-tight sm:text-4xl">Ready for Your Next Journey?</h2>
                <p class="mx-auto mt-4 max-w-2xl text-base text-slate-300">
                    Book your ride with {{ $brandName }} and enjoy a comfortable, reliable travel experience.
                </p>
                <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    <a
                        href="#book"
                        class="inline-flex h-11 w-full items-center justify-center rounded-lg bg-primary px-6 text-sm font-semibold text-primary-foreground transition-opacity hover:opacity-90 sm:w-auto"
                    >
                        Book a Taxi
                    </a>
                    <a
                        href="tel:{{ $company['phone_href'] }}"
                        class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg border border-white/25 bg-white/10 px-6 text-sm font-semibold text-white transition-colors hover:bg-white/20 sm:w-auto"
                    >
                        Call Now
                    </a>
                    <a
                        href="{{ $whatsappHref }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-whatsapp px-6 text-sm font-semibold text-white transition-opacity hover:opacity-90 sm:w-auto"
                    >
                        WhatsApp Us
                    </a>
                </div>
            </div>
        </section>
    </main>
@endsection
