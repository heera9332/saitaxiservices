<!DOCTYPE html>
@php
    $company = \App\Support\CompanySettings::get();
    $brandName = $company['name'] ?: config('app.name', 'Sai Taxi Service');
    $whatsappHref = 'https://wa.me/'.preg_replace('/\D+/', '', (string) $company['whatsapp']).'?text='.rawurlencode('Hello '.$brandName.', I would like to book a taxi.');
    $structuredData = [
        '@context' => 'https://schema.org',
        '@type' => 'TaxiService',
        'name' => $brandName,
        'description' => $company['tagline'],
        'url' => url('/'),
        'telephone' => $company['phone'],
        'email' => $company['email'],
        'areaServed' => $company['locations'],
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $company['address'],
            'addressLocality' => $company['city'],
            'addressRegion' => $company['region'],
            'addressCountry' => $company['country'],
        ],
    ];
@endphp
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @isset($post)
        <title>{{ $post->meta_title ?: $post->title.' | '.config('app.name') }}</title>
        <meta name="description" content="{{ $post->meta_description ?: $post->excerpt }}">
        <link rel="canonical" href="{{ $post->id === $homePageId ? route('home') : ($blogPosts ? $blogPosts->url($blogPosts->currentPage()) : route('content.show', $post->slug)) }}">
    @else
        <meta name="description" content="{{ $company['tagline'] }}">
        <title>{{ $brandName }} — Your Journey, Our Responsibility</title>
    @endisset

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&family=plus-jakarta-sans:600,700,800&display=swap" rel="stylesheet" />

    <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

    @viteReactRefresh
    @vite(['resources/css/website.css', 'resources/js/website.js'])

    @include('website.theme')
</head>
<body class="min-h-screen bg-background pb-16 text-foreground antialiased md:pb-0">
    {{-- Sticky Header --}}
    <header class="sticky top-0 z-40 border-b border-border bg-background/95 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5 font-heading font-extrabold tracking-tight text-foreground">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary text-primary-foreground shadow-sm">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/>
                        <circle cx="7" cy="17" r="2"/>
                        <path d="M9 17h6"/>
                        <circle cx="17" cy="17" r="2"/>
                    </svg>
                </span>
                <span class="text-base sm:text-lg">{{ $brandName }}</span>
            </a>

            <nav aria-label="Main navigation" class="hidden items-center gap-5 text-sm font-medium text-muted-foreground lg:flex">
                <a href="{{ route('home') }}" class="transition-colors hover:text-foreground">Home</a>
                <a href="{{ $bookingUrl }}#services" class="transition-colors hover:text-foreground">Services</a>
                <a href="{{ $bookingUrl }}#fleet" class="transition-colors hover:text-foreground">Fleet &amp; Rates</a>
                <a href="{{ $bookingUrl }}#routes" class="transition-colors hover:text-foreground">Popular Routes</a>
                <a href="{{ $bookingUrl }}#about" class="transition-colors hover:text-foreground">About Us</a>
                <a href="{{ $bookingUrl }}#contact" class="transition-colors hover:text-foreground">Contact</a>
            </nav>

            <div class="flex items-center gap-2">
                <a
                    href="tel:{{ $company['phone_href'] }}"
                    class="hidden items-center gap-1.5 rounded-lg px-2.5 py-2 text-sm font-semibold text-foreground transition-colors hover:text-primary xl:inline-flex"
                >
                    <svg class="h-4 w-4 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                    </svg>
                    {{ $company['phone'] }}
                </a>
                <button
                    id="theme-toggle"
                    type="button"
                    aria-label="Toggle dark mode"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-input bg-background text-foreground transition-colors hover:bg-accent hover:text-accent-foreground"
                >
                    <svg class="hidden h-4 w-4 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"/>
                        <path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>
                    </svg>
                    <svg class="block h-4 w-4 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
                    </svg>
                </button>
                <a
                    href="{{ $bookingUrl }}#book"
                    class="hidden items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm transition-opacity hover:opacity-90 sm:inline-flex"
                >
                    Book a Taxi
                </a>
                <button
                    id="mobile-menu-toggle"
                    type="button"
                    aria-expanded="false"
                    aria-controls="mobile-nav"
                    aria-label="Toggle navigation menu"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-input bg-background text-foreground transition-colors hover:bg-accent lg:hidden"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile Navigation --}}
        <nav id="mobile-nav" aria-label="Mobile navigation" class="hidden border-t border-border bg-background px-4 py-4 lg:hidden">
            <div class="mx-auto grid max-w-7xl gap-1 text-sm font-medium">
                <a href="{{ route('home') }}" class="rounded-lg px-3 py-2 text-foreground hover:bg-muted">Home</a>
                <a href="{{ $bookingUrl }}#services" class="rounded-lg px-3 py-2 text-foreground hover:bg-muted">Services</a>
                <a href="{{ $bookingUrl }}#fleet" class="rounded-lg px-3 py-2 text-foreground hover:bg-muted">Fleet &amp; Rates</a>
                <a href="{{ $bookingUrl }}#routes" class="rounded-lg px-3 py-2 text-foreground hover:bg-muted">Popular Routes</a>
                <a href="{{ $bookingUrl }}#about" class="rounded-lg px-3 py-2 text-foreground hover:bg-muted">About Us</a>
                <a href="{{ $blogUrl }}" class="rounded-lg px-3 py-2 text-foreground hover:bg-muted">Travel Guides</a>
                <a href="{{ $bookingUrl }}#contact" class="rounded-lg px-3 py-2 text-foreground hover:bg-muted">Contact</a>
                <a href="tel:{{ $company['phone_href'] }}" class="mt-2 inline-flex items-center justify-center gap-2 rounded-lg border border-input px-3 py-2.5 font-semibold text-foreground hover:bg-muted">
                    Call {{ $company['phone'] }}
                </a>
                <a href="{{ $bookingUrl }}#book" class="mt-1 inline-flex items-center justify-center rounded-lg bg-primary px-3 py-2.5 font-semibold text-primary-foreground hover:opacity-90">
                    Book a Taxi
                </a>
            </div>
        </nav>
    </header>

    @yield('content')

    {{-- Deep Charcoal Footer --}}
    <footer class="bg-[#111827] text-slate-300">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-10 sm:grid-cols-2 lg:grid-cols-4">
                <div class="space-y-4">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 font-heading font-extrabold tracking-tight text-white">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/>
                                <circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>
                            </svg>
                        </span>
                        <span class="text-lg">{{ $brandName }}</span>
                    </a>
                    <p class="text-sm leading-relaxed text-slate-400">{{ $company['tagline'] }}</p>
                    <div class="flex items-center gap-3">
                        @if (! empty($company['social']['facebook']))
                            <a href="{{ $company['social']['facebook'] }}" target="_blank" rel="noopener noreferrer" class="text-slate-400 transition-colors hover:text-primary" aria-label="Facebook">Facebook</a>
                        @endif
                        @if (! empty($company['social']['instagram']))
                            <a href="{{ $company['social']['instagram'] }}" target="_blank" rel="noopener noreferrer" class="text-slate-400 transition-colors hover:text-primary" aria-label="Instagram">Instagram</a>
                        @endif
                        @if (! empty($company['social']['twitter']))
                            <a href="{{ $company['social']['twitter'] }}" target="_blank" rel="noopener noreferrer" class="text-slate-400 transition-colors hover:text-primary" aria-label="Twitter">Twitter</a>
                        @endif
                    </div>
                </div>

                <div>
                    <h3 class="text-sm font-semibold text-white">Quick Links</h3>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        <li><a href="{{ route('home') }}" class="transition-colors hover:text-primary">Home</a></li>
                        <li><a href="{{ $bookingUrl }}#services" class="transition-colors hover:text-primary">Services</a></li>
                        <li><a href="{{ $bookingUrl }}#fleet" class="transition-colors hover:text-primary">Fleet &amp; Rates</a></li>
                        <li><a href="{{ $bookingUrl }}#routes" class="transition-colors hover:text-primary">Popular Routes</a></li>
                        <li><a href="{{ $bookingUrl }}#track" class="transition-colors hover:text-primary">Track Booking</a></li>
                        <li><a href="{{ $bookingUrl }}#faq" class="transition-colors hover:text-primary">FAQs</a></li>
                        <li><a href="{{ $blogUrl }}" class="transition-colors hover:text-primary">Routes &amp; Blog</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-sm font-semibold text-white">Services &amp; Areas</h3>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        @foreach (array_slice($company['services'], 0, 5) as $service)
                            <li><a href="{{ $bookingUrl }}#services" class="transition-colors hover:text-primary">{{ $service['title'] }}</a></li>
                        @endforeach
                    </ul>
                    <div class="mt-4 flex flex-wrap gap-1.5">
                        @foreach ($company['locations'] as $location)
                            <span class="rounded-md bg-white/10 px-2 py-0.5 text-xs text-slate-300">{{ $location }}</span>
                        @endforeach
                    </div>
                </div>

                <div>
                    <h3 class="text-sm font-semibold text-white">Contact Us</h3>
                    <ul class="mt-4 space-y-3 text-sm">
                        <li>
                            <a href="tel:{{ $company['phone_href'] }}" class="font-medium text-white transition-colors hover:text-primary">{{ $company['phone'] }}</a>
                        </li>
                        <li>
                            <a href="mailto:{{ $company['email'] }}" class="break-all transition-colors hover:text-primary">{{ $company['email'] }}</a>
                        </li>
                        <li class="text-slate-400">{{ $company['address'] }}</li>
                        <li>
                            <a href="{{ $whatsappHref }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-lg bg-whatsapp px-3.5 py-2 text-xs font-semibold text-white transition-opacity hover:opacity-90">
                                WhatsApp Us
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="mt-12 flex flex-col items-center justify-between gap-4 border-t border-white/10 pt-8 text-xs text-slate-400 sm:flex-row">
                <p>&copy; {{ date('Y') }} {{ $brandName }}. All rights reserved.</p>
                <div class="flex flex-wrap items-center justify-center gap-5">
                    @foreach ($pages as $page)
                        <a href="{{ $page->id === $homePageId ? route('home') : route('content.show', $page->slug) }}" class="transition-colors hover:text-primary">{{ $page->title }}</a>
                    @endforeach
                    <a href="{{ route('login') }}" class="font-medium text-white transition-colors hover:text-primary">Admin Login</a>
                </div>
            </div>
        </div>
    </footer>

    {{-- Floating WhatsApp Button --}}
    <a
        href="{{ $whatsappHref }}"
        target="_blank"
        rel="noopener noreferrer"
        aria-label="Chat on WhatsApp"
        class="fixed right-4 bottom-20 z-40 inline-flex h-12 w-12 items-center justify-center rounded-full bg-whatsapp text-white shadow-lg transition-transform hover:scale-105 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-whatsapp focus-visible:ring-offset-2 md:right-6 md:bottom-6 md:h-14 md:w-14"
    >
        <svg class="h-6 w-6 md:h-7 md:w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
        </svg>
    </a>

    {{-- Mobile Sticky Bottom Bar --}}
    <div class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-2 border-t border-border bg-background/95 p-2 backdrop-blur-md md:hidden">
        <a
            href="tel:{{ $company['phone_href'] }}"
            class="inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-input bg-background text-sm font-semibold text-foreground"
        >
            <svg class="h-4 w-4 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
            </svg>
            Call Now
        </a>
        <a
            href="{{ $bookingUrl }}#book"
            class="ml-2 inline-flex h-10 items-center justify-center rounded-lg bg-primary text-sm font-semibold text-primary-foreground"
        >
            Book Taxi
        </a>
    </div>
</body>
</html>
