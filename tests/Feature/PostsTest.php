<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_static_templates_use_published_page_data_and_metadata(): void
    {
        $this->withoutVite();
        $views = Storage::fake('views');
        $views->put('website/pages/airport-transfer.blade.php', <<<'BLADE'
            @extends('website.layout')
            @section('metadata')
                <title>Static title</title>
                <meta name="description" content="Static description">
            @endsection
            @section('content')
                <h1>Static heading</h1>
                <p>Static section content</p>
            @endsection
            BLADE);
        view()->addLocation($views->path(''));

        $this->get('/airport-transfer')->assertNotFound();

        $page = Post::factory()->create([
            'post_type' => 'page', 'slug' => 'airport-transfer', 'status' => 'draft',
            'title' => 'Airport transfers', 'content' => 'Meet your driver at arrivals.',
            'meta_title' => 'Airport taxis', 'meta_description' => 'Pickup & drop-off',
        ]);
        $this->get('/airport-transfer')->assertNotFound();

        $page->update(['status' => 'published']);
        $this->get('/airport-transfer')->assertOk()->assertViewIs('website.pages.airport-transfer')
            ->assertSee('<title>Airport taxis</title>', false)
            ->assertSee('<meta name="description" content="Pickup &amp; drop-off">', false)
            ->assertSee('<link rel="canonical" href="'.route('content.show', $page->slug).'">', false)
            ->assertDontSee('Static title')->assertDontSee('Static description')
            ->assertSee('<h1>Static heading</h1>', false)->assertSee('Static section content')
            ->assertDontSee('Meet your driver at arrivals.');
        $this->get('/post/airport-transfer')->assertNotFound();

        $page->update(['post_type' => 'post']);
        $this->get('/airport-transfer')->assertOk()->assertViewIs('website.post')->assertSee($page->title);
    }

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
