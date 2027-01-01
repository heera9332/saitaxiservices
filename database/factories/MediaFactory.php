<?php

namespace Database\Factories;

use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->words(3, true),
            'file_name' => fake()->word().'.png',
            'path' => 'media/'.fake()->uuid().'.png',
            'size' => 68,
            'mime_type' => 'image/png',
            'width' => 1,
            'height' => 1,
        ];
    }
}
