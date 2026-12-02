<?php

namespace Database\Seeders;

use App\Models\Blog;
use App\Models\BlogComment;
use Illuminate\Database\Seeder;

class BlogCommentSeeder extends Seeder
{
    public function run(): void
    {
        Blog::query()
            ->withCount('comments')
            ->get()
            ->each(function (Blog $blog): void {
                if ($blog->comments_count >= 3) {
                    return;
                }

                $targetCount = fake()->numberBetween(3, 6);

                BlogComment::factory()
                    ->count($targetCount - $blog->comments_count)
                    ->for($blog)
                    ->create();
            });
    }
}
