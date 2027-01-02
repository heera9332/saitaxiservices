<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class GlobalSettingsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_selected_home_and_blog_use_the_shared_website_layout(): void
    {
        $this->withoutVite();
        $home = Post::factory()->create([
            'post_type' => 'page',
            'content' => '## Our taxi service',
            'meta_title' => 'Home SEO Title',
            'meta_description' => 'Home SEO Description',
        ]);
        $blog = Post::factory()->create(['post_type' => 'page', 'slug' => 'news']);
        $post = Post::factory()->create(['content' => '![Our cab](/storage/cab.jpg)']);
        $selection = ['home_page_id' => $home->id, 'blog_page_id' => $blog->id];

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->putJson(route('api.admin.global.update'), $selection)->assertOk()->assertJson($selection);
        $this->getJson(route('api.admin.global.show'))->assertOk()->assertJson($selection)->assertJsonCount(2, 'pages');
        $this->get('/')->assertOk()
            ->assertViewIs('website.home')
            ->assertSee('id="booking-form"', false)
            ->assertDontSee('<h2>Our taxi service</h2>', false)
            ->assertSee('<title>Home SEO Title</title>', false)
            ->assertSee('<meta name="description" content="Home SEO Description">', false)
            ->assertSee('<link rel="canonical" href="'.route('home').'">', false)
            ->assertSee('href="'.route('home').'#book"', false);
        $this->get('/'.$home->slug)->assertRedirect(route('home'));
        $this->get('/news')->assertOk()->assertSee($post->title)->assertSee(route('content.show', $post->slug));
        $this->get('/'.$post->slug)->assertOk()->assertSee('id="theme-toggle"', false)
            ->assertSee('Fleet & Rates')->assertSee('Admin Login')->assertSee($blog->title)
            ->assertSee('src="/storage/cab.jpg"', false);

        $home->update(['status' => 'draft']);
        $this->get('/')->assertNotFound();
        $this->get('/'.$home->slug)->assertNotFound();

        $home->update(['status' => 'published', 'published_at' => now()->addHour()]);
        $this->get('/')->assertNotFound();

        $home->delete();
        $this->get('/')->assertOk()
            ->assertSee('id="booking-form"', false)
            ->assertDontSee('<title>Home SEO Title</title>', false);
        $this->getJson(route('api.admin.global.show'))->assertJsonPath('home_page_id', null);
        $this->putJson(route('api.admin.global.update'), ['home_page_id' => null, 'blog_page_id' => null])->assertOk();
        $this->get('/news')->assertOk()->assertDontSee($post->title);
    }

    public function test_blog_paginates_only_published_posts_newest_first(): void
    {
        $this->withoutVite();
        $this->freezeTime();
        $blog = Post::factory()->create(['post_type' => 'page']);
        Post::factory()->count(10)->create();
        $latest = Post::factory()->create(['title' => 'Latest guide', 'published_at' => now()]);
        $oldest = Post::factory()->create(['title' => 'First guide', 'published_at' => now()->subYear()]);
        $draft = Post::factory()->create(['status' => 'draft']);
        $future = Post::factory()->create(['published_at' => now()->addHour()]);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->putJson(route('api.admin.global.update'), ['home_page_id' => null, 'blog_page_id' => $blog->id])->assertOk();

        $this->get('/'.$blog->slug)->assertOk()->assertSee($latest->title)->assertDontSee($oldest->title)
            ->assertDontSee($draft->title)->assertDontSee($future->title)
            ->assertViewHas('blogPosts', fn ($posts): bool => $posts->total() === 12 && $posts->first()->id === $latest->id);
        $this->get('/'.$blog->slug.'?page=2')->assertOk()->assertSee($oldest->title);
        $this->get('/no-such-page')->assertNotFound();
    }

    public function test_invalid_or_identical_page_choices_return_422(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $page = Post::factory()->create(['post_type' => 'page']);
        $draft = Post::factory()->create(['post_type' => 'page', 'status' => 'draft']);
        $future = Post::factory()->create(['post_type' => 'page', 'published_at' => now()->addDay()]);
        $post = Post::factory()->create();
        $this->getJson(route('api.admin.global.show'))->assertOk()->assertJsonCount(1, 'pages')->assertJsonPath('pages.0.id', $page->id);
        $this->putJson(route('api.admin.global.update'), ['home_page_id' => $page->id, 'blog_page_id' => (string) $page->id])
            ->assertUnprocessable()->assertJsonValidationErrors('blog_page_id');
        $this->putJson(route('api.admin.global.update'), ['home_page_id' => $draft->id, 'blog_page_id' => $future->id])
            ->assertUnprocessable()->assertJsonValidationErrors(['home_page_id', 'blog_page_id']);
        $this->putJson(route('api.admin.global.update'), ['home_page_id' => $post->id, 'blog_page_id' => 99999])
            ->assertUnprocessable()->assertJsonValidationErrors(['home_page_id', 'blog_page_id']);
        $this->assertDatabaseMissing('settings', ['key' => 'global']);
    }

    public function test_guests_receive_401_and_customers_receive_403_for_global_settings(): void
    {
        $this->getJson(route('api.admin.global.show'))->assertUnauthorized();
        $this->actingAs(User::factory()->create(['role' => UserRole::Customer]))
            ->putJson(route('api.admin.global.update'), ['home_page_id' => null, 'blog_page_id' => null])->assertForbidden();
    }

    public function test_admin_can_update_company_settings_and_website_renders_them(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->getJson(route('api.admin.global.show'))
            ->assertOk()
            ->assertJsonStructure(['company' => ['name', 'phone', 'whatsapp', 'email', 'address', 'social', 'locations', 'services', 'routes', 'benefits', 'faqs']]);

        $this->putJson(route('api.admin.global.update'), [
            'home_page_id' => null,
            'blog_page_id' => null,
            'company' => [
                'name' => 'Sai Express Cabs',
                'tagline' => 'Fast and safe intercity taxis.',
                'phone' => '+91 91111 22222',
                'whatsapp' => '919111122222',
                'email' => 'care@saiexpress.in',
                'address' => 'Station Road, Mathura',
                'city' => 'Mathura',
                'region' => 'Uttar Pradesh',
                'country' => 'IN',
                'social' => [
                    'facebook' => 'https://facebook.com/saiexpress',
                    'instagram' => '',
                    'twitter' => '',
                ],
                'locations' => ['Mathura', 'Lucknow'],
                'services' => [
                    ['icon' => 'plane', 'title' => 'VIP Airport Drop', 'description' => 'Prompt pickups.', 'trip_type' => 'one_way'],
                ],
                'routes' => [
                    ['from' => 'Lucknow', 'to' => 'Ayodhya', 'distance' => '~135 km', 'duration' => '~2.5 hrs', 'trip_type' => 'one_way'],
                ],
                'benefits' => [
                    ['icon' => 'shield-check', 'title' => 'GPS Tracked Rides', 'description' => 'Safe travel.'],
                ],
                'faqs' => [
                    ['question' => 'Do you accept UPI?', 'answer' => 'Yes, via Razorpay.'],
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('company.name', 'Sai Express Cabs')
            ->assertJsonPath('company.phone_href', '+919111122222');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Sai Express Cabs')
            ->assertSee('+91 91111 22222')
            ->assertSee('care@saiexpress.in')
            ->assertSee('Station Road, Mathura')
            ->assertSee('VIP Airport Drop')
            ->assertSee('Lucknow')
            ->assertSee('Ayodhya')
            ->assertSee('GPS Tracked Rides')
            ->assertSee('Do you accept UPI?');

        $this->putJson(route('api.admin.global.update'), [
            'home_page_id' => null,
            'blog_page_id' => null,
            'company' => [
                'name' => 'Sai Express Cabs',
                'phone' => '+91 91111 22222',
                'email' => 'not-an-email',
                'social' => ['facebook' => 'bad-url'],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors(['company.email', 'company.social.facebook']);
    }
}
