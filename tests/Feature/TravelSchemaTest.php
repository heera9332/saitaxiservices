<?php

namespace Tests\Feature;

use App\Enums\TourBookingStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Post;
use App\Models\TourManagement;
use App\Models\TourPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class TravelSchemaTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_tour_details_are_ordered_and_deleted_with_the_package(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $id = $this->actingAs($admin)->postJson(route('api.admin.tour-packages.store'), [
            'title' => 'Braj tour',
            'itineraries' => [
                ['day_number' => 2, 'title' => 'Mathura'],
                ['day_number' => 1, 'title' => 'Vrindavan'],
            ],
            'inclusions' => ['Transport'],
            'exclusions' => ['Meals'],
        ])->assertCreated()->assertJsonPath('data.itineraries.0.title', 'Vrindavan')
            ->assertJsonPath('data.inclusions.0', 'Transport')->assertJsonPath('data.exclusions.0', 'Meals')
            ->json('data.id');

        $package = TourPackage::query()->findOrFail($id);
        $this->assertTrue($package->itineraries->first()->package->is($package));
        $package->delete();

        foreach (['tour_itineraries', 'tour_inclusions', 'tour_exclusions'] as $table) {
            $this->assertDatabaseMissing($table, ['tour_package_id' => $id]);
        }
    }

    public function test_removing_a_category_preserves_the_post(): void
    {
        $category = Category::factory()->create();
        $post = Post::factory()->for($category)->create();
        $this->assertTrue($category->publishedPosts->contains($post));

        $category->delete();

        $this->assertDatabaseHas('posts', ['id' => $post->id, 'category_id' => null]);
    }

    public function test_dashboard_counts_tour_enquiries_without_exposing_client_details(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'profile_image' => 'avatar.jpg']);
        $enquiry = TourManagement::factory()->create(['booking_status' => TourBookingStatus::InProgress]);

        $this->actingAs($admin)->getJson(route('api.admin.dashboard'))->assertOk()
            ->assertJsonPath('stats.tour_enquiries', 1)->assertDontSee($enquiry->client_name);

        $this->getJson(route('api.admin.tour-management.index'))->assertOk()
            ->assertJsonPath('data.0.booking_status', 'In Progress');
    }
}
