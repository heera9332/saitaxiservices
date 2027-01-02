<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class PostController extends Controller
{
    /**
     * Display a listing of posts with their category.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $posts = Post::query()->with('category')
            ->where('post_type', $request->string('post_type', 'post')->toString())
            ->latest()->latest('id');

        if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $posts->where(function (Builder $query) use ($term): void {
                $query->where('title', 'like', $term)
                    ->orWhere('slug', 'like', $term)
                    ->orWhere('excerpt', 'like', $term);
            });
        }

        if ($request->filled('status')) {
            $posts->where('status', $request->string('status')->toString());
        }

        if ($request->filled('category_id')) {
            $posts->where('category_id', $request->integer('category_id'));
        }

        $perPage = max(1, min(100, $request->integer('per_page', 20)));

        return PostResource::collection($posts->paginate($perPage)->withQueryString());
    }

    /**
     * Store a newly created post.
     */
    public function store(StorePostRequest $request): JsonResponse
    {
        $validated = $this->attributes($request);

        $post = Post::query()->create($validated);
        $post->load('category');

        return (new PostResource($post))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified post.
     */
    public function show(Post $post): PostResource
    {
        $post->load('category');

        return new PostResource($post);
    }

    /**
     * Update the specified post.
     */
    public function update(StorePostRequest $request, Post $post): PostResource
    {
        $post->update($this->attributes($request, $post));
        $post->load('category');

        return new PostResource($post);
    }

    /** @return array<string, mixed> */
    private function attributes(StorePostRequest $request, ?Post $post = null): array
    {
        $data = $request->validated();
        $data['post_type'] ??= $post?->post_type ?? 'post';
        $data['status'] ??= $post?->status ?? 'published';

        $data['slug'] ??= $post?->slug;
        if (! isset($data['slug'])) {
            $base = Str::substr(Str::slug(Str::transliterate($data['title'])), 0, 210) ?: $data['post_type'];
            $slug = $base;
            $suffix = 2;
            while (in_array($slug, Post::RESERVED_SLUGS, true)
                || Post::query()->where('slug', $slug)->exists()) {
                $slug = $base.'-'.$suffix++;
            }
            $data['slug'] = $slug;
        }

        if ($data['status'] === 'published' && (! $post?->published_at || array_key_exists('published_at', $data))) {
            $data['published_at'] ??= now();
        }
        if (isset($data['published_at'])) {
            $data['published_at'] = Carbon::parse($data['published_at'])->utc();
        }

        return $data;
    }

    /**
     * Remove the specified post.
     */
    public function destroy(Post $post): Response
    {
        $post->delete();

        return response()->noContent();
    }
}
