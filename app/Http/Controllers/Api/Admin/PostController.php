<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class PostController extends Controller
{
    /**
     * Display a listing of posts with their category.
     */
    public function index(): AnonymousResourceCollection
    {
        $posts = Post::query()->with('category')->latest()->get();

        return PostResource::collection($posts);
    }

    /**
     * Store a newly created post.
     */
    public function store(StorePostRequest $request): JsonResponse
    {
        $validated = $request->validated();
        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['title']);
        }
        if (($validated['status'] ?? 'published') === 'published' && empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }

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
        $post->update($request->validated());
        $post->load('category');

        return new PostResource($post);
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
