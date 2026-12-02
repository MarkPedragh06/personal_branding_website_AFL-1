<?php

namespace Database\Factories;

use App\Models\Blog;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Blog>
 */
class BlogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(6);

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'image_path' => null,
            'author' => fake()->name(),
            'published_at' => fake()->date(),
            'category_id' => Category::query()->inRandomOrder()->value('id') ?? Category::factory(),
            'content' => fake()->paragraphs(4, true),
            'short_desc' => fake()->sentence(16),
        ];
    }
}
