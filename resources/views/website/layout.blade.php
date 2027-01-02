<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @isset($post)
        <title>{{ $post->meta_title ?: $post->title.' | '.config('app.name') }}</title>
        <meta name="description" content="{{ $post->meta_description ?: $post->excerpt }}">
        <link rel="canonical" href="{{ $post->id === $homePageId ? route('home') : ($blogPosts ? $blogPosts->url($blogPosts->currentPage()) : route('content.show', $post->slug)) }}">
    @else
        <meta name="description" content="Sai Taxi Services — Reliable 24/7 one-way, round-trip, local hourly cabs and curated tour packages with transparent fares.">
        <title>{{ config('app.name', 'Sai Taxi Services') }} — Reliable 24/7 Taxi &amp; Tour Booking</title>
    @endisset

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

    @viteReactRefresh
    @vite(['resources/css/website.css', 'resources/js/website.js'])

    @include('website.theme')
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
                <a href="{{ $bookingUrl }}#fleet" class="transition-colors hover:text-foreground">Fleet &amp; Rates</a>
                <a href="{{ $bookingUrl }}#tours" class="transition-colors hover:text-foreground">Tour Packages</a>
                <a href="{{ $bookingUrl }}#track" class="transition-colors hover:text-foreground">Track Ride</a>
                <a href="{{ $blogUrl }}" class="transition-colors hover:text-foreground">Blogs</a>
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
                    href="{{ route('login') }}"
                    class="hidden items-center justify-center rounded-md border border-input bg-background px-3 py-2 text-sm font-medium text-foreground transition-colors hover:bg-accent hover:text-accent-foreground sm:inline-flex"
                >
                    Admin Panel
                </a>
                <a
                    href="{{ $bookingUrl }}#book"
                    class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm transition-opacity hover:opacity-90"
                >
                    Book a Cab
                </a>
            </div>
        </div>
    </header>

    @yield('content')

    {{-- Footer --}}
    <footer class="border-t border-border bg-card py-10 text-card-foreground">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 text-sm text-muted-foreground sm:flex-row sm:px-6 lg:px-8">
            <p>&copy; {{ date('Y') }} {{ config('app.name', 'Sai Taxi Services') }}. All rights reserved.</p>
            <div class="flex flex-wrap items-center gap-5">
                @foreach ($pages as $page)
                    <a href="{{ $page->id === $homePageId ? route('home') : route('content.show', $page->slug) }}" class="hover:text-foreground">{{ $page->title }}</a>
                @endforeach
                <a href="{{ $bookingUrl }}#book" class="transition-colors hover:text-foreground">Book</a>
                <a href="{{ $bookingUrl }}#fleet" class="transition-colors hover:text-foreground">Fleet</a>
                <a href="{{ $bookingUrl }}#tours" class="transition-colors hover:text-foreground">Tours</a>
                <a href="{{ $bookingUrl }}#track" class="transition-colors hover:text-foreground">Track</a>
                <a href="{{ route('login') }}" class="font-medium text-foreground transition-colors hover:text-primary">Admin Login</a>
            </div>
        </div>
    </footer>
</body>
</html>
