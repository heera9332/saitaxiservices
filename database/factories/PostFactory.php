<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(5);

        return [
            'category_id' => Category::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(10, 999),
            'excerpt' => fake()->sentence(12),
            'status' => 'published',
            'content' => fake()->paragraphs(3, true),
            'featured_image' => null,
            'meta_title' => $title,
            'meta_description' => fake()->sentence(15),
            'published_at' => now()->subDay(),
        ];
    }
}
