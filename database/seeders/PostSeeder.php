<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $routeCategory = Category::query()->where('slug', 'book-taxi')->first();
        $locationCategory = Category::query()->where('slug', 'our-location')->first();

        $posts = [
            [
                'category_id' => $routeCategory?->id,
                'title' => 'Delhi to Vrindavan Taxi Service',
                'slug' => 'delhi-to-vrindavan-taxi-service',
                'excerpt' => 'Comfortable one-way and round-trip AC cabs from Delhi & IGI Airport to Vrindavan via Yamuna Expressway.',
                'status' => 'published',
                'content' => 'Travel smoothly from Delhi to Vrindavan in verified AC sedans and Innova Crystas with fixed upfront fares and 24/7 dispatch support.',
                'meta_title' => 'Delhi to Vrindavan Taxi Service | Sai Taxi Services',
                'meta_description' => 'Book affordable Delhi to Vrindavan cabs with transparent per-km pricing and professional drivers.',
                'published_at' => now()->subDays(2),
            ],
            [
                'category_id' => $locationCategory?->id,
                'title' => '24/7 Local & Outstation Taxi in Mathura',
                'slug' => 'taxi-service-in-mathura',
                'excerpt' => 'Reliable station pickups, temple sightseeing tours, and highway cabs across Mathura and nearby cities.',
                'status' => 'published',
                'content' => 'Book clean hatchbacks, sedans, Ertiga, and Innova Crysta taxis in Mathura for local hourly packages and intercity trips.',
                'meta_title' => 'Mathura Taxi Service | Sai Taxi Services',
                'meta_description' => 'Instant taxi booking in Mathura for local sightseeing, railway station transfers, and outstation rides.',
                'published_at' => now()->subDay(),
            ],
        ];

        foreach ($posts as $post) {
            Post::query()->updateOrCreate(['slug' => $post['slug']], $post);
        }
    }
}
