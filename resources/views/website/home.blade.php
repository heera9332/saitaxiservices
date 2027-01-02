@extends('website.layout')

@section('content')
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
                        <div class="mb-5">
                            <h2 id="booking-title" tabindex="-1" class="text-xl font-bold tracking-tight">Book Your Ride</h2>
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
                                            class="min-h-8 cursor-pointer rounded-md px-2 text-muted-foreground transition-colors hover:bg-background sm:px-3 focus-visible:ring-2 focus-visible:ring-ring aria-selected:bg-primary aria-selected:text-primary-foreground aria-selected:shadow-sm aria-selected:hover:bg-primary">
                                            {{ $label }}
                                        </button>
                                    @endforeach
                                </div>

                                <div id="trip-panel" role="tabpanel" aria-labelledby="trip-round_trip" class="space-y-4">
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
                            <div id="booking-feedback" class="hidden rounded-lg border p-3 text-sm" role="status"></div>

                            <button
                                id="booking-submit"
                                type="submit"
                                class="inline-flex h-11 w-full items-center justify-center rounded-md bg-primary px-6 text-sm font-semibold text-primary-foreground shadow-sm transition-opacity hover:opacity-90 disabled:pointer-events-none disabled:opacity-50"
                            >
                                Continue to Checkout →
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
                    @forelse ($posts as $article)
                        <article class="flex flex-col rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm">
                            @if ($article->category)
                                <span class="w-fit rounded-md bg-secondary px-2 py-0.5 text-xs font-medium text-secondary-foreground">{{ $article->category->name }}</span>
                            @endif
                            <h3 class="mt-3 text-lg font-bold"><a class="hover:underline" href="{{ route('content.show', $article->slug) }}">{{ $article->title }}</a></h3>
                            <p class="mt-2 text-sm text-muted-foreground">{{ $article->excerpt }}</p>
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
@endsection
