@extends('website.layout')

@section('metadata')
    <title>{{ $post->meta_title ?: $post->title.' | '.config('app.name') }}</title>
    <meta name="description" content="{{ $post->meta_description ?: $post->excerpt }}">
    <link rel="canonical" href="{{ $post->id === $homePageId ? route('home') : ($blogPosts ? $blogPosts->url($blogPosts->currentPage()) : route('content.show', $post->slug)) }}">
@endsection

@section('content')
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
            <div class="space-y-5 leading-8 [&_a]:text-primary [&_a]:underline [&_h2]:text-2xl [&_h2]:font-bold [&_h3]:text-xl [&_h3]:font-semibold [&_ol]:list-decimal [&_ol]:pl-6 [&_ul]:list-disc [&_ul]:pl-6 [&_pre]:overflow-auto [&_blockquote]:border-l-4 [&_blockquote]:pl-4 [&_blockquote]:italic">
                {!! Str::markdown($post->content ?? '', ['html_input' => 'escape', 'allow_unsafe_links' => false, 'max_nesting_level' => 20]) !!}
            </div>
        </article>

        @if ($blogPosts)
            <section class="mt-10 grid gap-6 border-t pt-8" aria-label="Blog posts">
                @forelse ($blogPosts as $article)
                    <article class="flex flex-col gap-4 rounded-xl border bg-card p-5 text-card-foreground sm:flex-row">
                        @if ($article->featured_image)
                            <img class="aspect-video rounded-lg object-cover sm:w-44" loading="lazy" src="{{ $article->featured_image }}" alt="">
                        @endif
                        <div class="grid content-start gap-2 wrap-anywhere">
                            @if ($article->published_at)
                                <time class="text-sm text-muted-foreground" datetime="{{ $article->published_at->toAtomString() }}">{{ $article->published_at->format('M j, Y') }}</time>
                            @endif
                            <h2 class="text-xl font-semibold">
                                <a class="hover:underline" href="{{ route('content.show', $article->slug) }}">{{ $article->title }}</a>
                            </h2>
                            <p class="text-muted-foreground">{{ $article->excerpt }}</p>
                        </div>
                    </article>
                @empty
                    <p class="text-muted-foreground">No posts have been published yet.</p>
                @endforelse
                {{ $blogPosts->links() }}
            </section>
        @endif
    </main>
@endsection
