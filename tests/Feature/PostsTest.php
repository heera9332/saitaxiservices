<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PostsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_staff_can_create_edit_publish_and_remove_a_page(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $id = $this->postJson(route('api.admin.posts.store'), [
            'title' => 'Our team', 'post_type' => 'page', 'status' => 'draft',
        ])->assertCreated()->assertJsonPath('data.post_type', 'page')->assertJsonPath('data.slug', 'our-team')->json('data.id');

        $this->get('/our-team')->assertNotFound();
        $this->patchJson(route('api.admin.posts.update', $id), [
            'title' => 'Meet the team', 'slug' => null, 'status' => 'published',
            'content' => "**Welcome**\n\n<script>alert(1)</script>", 'meta_title' => 'Our drivers',
        ])->assertOk()->assertJsonPath('data.slug', 'our-team');
        $this->assertDatabaseHas('posts', ['id' => $id, 'post_type' => 'page', 'status' => 'published']);
        $this->get('/our-team')->assertOk()->assertSee('<title>Our drivers</title>', false)
            ->assertSee('<strong>Welcome</strong>', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/post/our-team')->assertNotFound();
        $this->get(route('home'))->assertOk()->assertViewHas('posts', fn ($posts) => $posts->isEmpty())->assertSee('Meet the team');
        $this->getJson(route('api.public.config'))->assertOk()->assertJsonCount(0, 'posts');

        $this->deleteJson(route('api.admin.posts.destroy', $id))->assertNoContent();
        $this->assertDatabaseMissing('posts', ['id' => $id]);
    }

    public function test_posts_have_unique_public_urls_and_respect_publication_times(): void
    {
        $this->withoutVite();
        $this->freezeTime();
        Post::factory()->create(['post_type' => 'page', 'slug' => 'day-trip']);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->postJson(route('api.admin.posts.store'), [
                'title' => 'Day trip', 'published_at' => now()->addHour()->setTimezone('Asia/Kolkata')->toIso8601String(),
            ])->assertCreated()->assertJsonPath('data.post_type', 'post')->assertJsonPath('data.slug', 'day-trip-2');

        $this->get('/day-trip-2')->assertNotFound();
        $this->get('/post/day-trip-2')->assertNotFound();
        $this->travel(1)->hour();
        $this->get('/day-trip-2')->assertOk()->assertSee('Day trip');
        $this->get('/post/day-trip-2')->assertOk()->assertSee('Day trip');
        $this->get('/')->assertOk()->assertSee(route('content.show', 'day-trip-2'));
    }

    public function test_staff_can_filter_and_paginate_pages_separately_from_posts(): void
    {
        $page = Post::factory()->create(['post_type' => 'page', 'excerpt' => 'Airport', 'status' => 'archived']);
        Post::factory()->for($page->category)->create(['excerpt' => 'Airport', 'status' => 'archived']);
        Post::factory()->for($page->category)->create(['post_type' => 'page', 'excerpt' => 'Airport']);
        Post::factory()->create(['post_type' => 'page', 'excerpt' => 'Airport', 'status' => 'archived']);

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->getJson(route('api.admin.posts.index', [
                'post_type' => 'page', 'search' => 'Airport', 'category_id' => $page->category_id,
                'status' => 'archived', 'per_page' => 1,
            ]))->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $page->id);
        $this->getJson(route('api.admin.posts.index'))->assertOk()->assertJsonPath('meta.total', 1);
        $this->get('/'.$page->slug)->assertNotFound();
    }

    public function test_invalid_type_reserved_and_duplicate_slugs_return_422(): void
    {
        Post::factory()->create(['slug' => 'about']);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->postJson(route('api.admin.posts.store'), [
            'title' => 'About', 'slug' => 'about', 'post_type' => 'other',
        ])->assertUnprocessable()->assertJsonValidationErrors(['slug', 'post_type']);
        $this->postJson(route('api.admin.posts.store'), [
            'title' => 'Test', 'slug' => 'admin',
        ])->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->assertDatabaseCount('posts', 1);
    }

    public function test_guests_receive_401_and_customers_receive_403_for_content_management(): void
    {
        $this->getJson(route('api.admin.posts.index'))->assertUnauthorized();
        $this->actingAs(User::factory()->create(['role' => UserRole::Customer]))
            ->postJson(route('api.admin.posts.store'), ['title' => 'Private'])->assertForbidden();
        $this->assertDatabaseCount('posts', 0);
    }
}
