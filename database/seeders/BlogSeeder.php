<?php

namespace Database\Seeders;

use App\Models\Blog;
use App\Models\Category;
use Illuminate\Database\Seeder;

class BlogSeeder extends Seeder
{
    private const CATEGORY_NAMES = ['Education', 'Health', 'Business', 'Technology'];

    public function run(): void
    {
        foreach (self::CATEGORY_NAMES as $name) {
            Category::query()->firstOrCreate(['name' => $name]);
        }

        $categories = Category::query()
            ->whereIn('name', self::CATEGORY_NAMES)
            ->get();
        $unsupportedCategoryIds = Category::query()
            ->whereNotIn('name', self::CATEGORY_NAMES)
            ->pluck('id');
        $assignCategory = function (Blog $blog, int $index) use ($categories): void {
            $blog->category()->associate($categories[$index % $categories->count()]);
            $blog->save();
        };
        $hasUnusedCategories = Category::query()
            ->whereIn('name', self::CATEGORY_NAMES)
            ->whereDoesntHave('blogs')
            ->exists();

        if ($unsupportedCategoryIds->isNotEmpty() || $hasUnusedCategories) {
            Blog::query()->get()->each($assignCategory);
            Category::query()->whereIn('id', $unsupportedCategoryIds)->delete();
        }

        $numberOfBlogsToCreate = max(0, 48 - Blog::query()->count());
        $firstCategoryIndex = Blog::query()->count() % $categories->count();

        for ($index = 0; $index < $numberOfBlogsToCreate; $index++) {
            Blog::factory()->create([
                'category_id' => $categories[($firstCategoryIndex + $index) % $categories->count()]->getKey(),
            ]);
        }
    }
}
