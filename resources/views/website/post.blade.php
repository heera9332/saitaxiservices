<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $post->meta_title ?: $post->title.' | '.config('app.name') }}</title>
    <meta name="description" content="{{ $post->meta_description ?: $post->excerpt }}">
    <link rel="canonical" href="{{ route('content.show', $post->slug) }}">
    @vite('resources/css/website.css')
    @include('website.theme')
</head>
<body class="bg-background text-foreground">
    <header class="border-b border-border bg-card">
        <div class="mx-auto flex max-w-4xl items-center justify-between gap-4 px-5 py-4">
            <a class="text-lg font-bold" href="{{ route('home') }}">{{ config('app.name') }}</a>
            <a class="shrink-0 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground" href="{{ route('home') }}#book">Book a ride</a>
        </div>
    </header>
    <main class="mx-auto max-w-4xl px-5 py-12 sm:py-16">
        <article class="space-y-6 wrap-anywhere">
            @if ($post->post_type === 'post' && $post->published_at)
                <time class="text-sm text-muted-foreground" datetime="{{ $post->published_at->toAtomString() }}">{{ $post->published_at->format('M j, Y') }}</time>
            @endif
            <h1 class="text-3xl font-bold tracking-tight sm:text-5xl">{{ $post->title }}</h1>
            @if ($post->excerpt)
                <p class="text-xl leading-relaxed text-muted-foreground">{{ $post->excerpt }}</p>
            @endif
            @if ($post->featured_image)
                <img class="w-full rounded-xl" src="{{ $post->featured_image }}" alt="{{ $post->title }}">
            @endif
            <div class="space-y-5 leading-8 [&_a]:text-primary [&_a]:underline [&_h2]:text-2xl [&_h2]:font-bold [&_h3]:text-xl [&_h3]:font-semibold [&_ol]:list-decimal [&_ol]:pl-6 [&_ul]:list-disc [&_ul]:pl-6 [&_pre]:overflow-auto">
                {!! Str::markdown($post->content ?? '', ['html_input' => 'escape', 'allow_unsafe_links' => false, 'max_nesting_level' => 20]) !!}
            </div>
        </article>
    </main>
</body>
</html>
