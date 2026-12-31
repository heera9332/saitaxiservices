<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Our Location',
                'slug' => 'our-location',
                'description' => 'Location based taxi service posts and landing pages',
                'status' => 'active',
            ],
            [
                'name' => 'Book Taxi',
                'slug' => 'book-taxi',
                'description' => 'Route based booking taxi posts',
                'status' => 'active',
            ],
            [
                'name' => 'Services',
                'slug' => 'services',
                'description' => 'Taxi and travel services',
                'status' => 'active',
            ],
        ];

        foreach ($categories as $category) {
            Category::query()->updateOrCreate(['slug' => $category['slug']], $category);
        }
    }
}
