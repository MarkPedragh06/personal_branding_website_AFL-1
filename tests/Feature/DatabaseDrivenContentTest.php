<?php

use App\Models\Blog;
use App\Models\BlogComment;
use App\Models\Category;
use App\Models\Portfolio;
use App\Models\Technology;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('renders blog and portfolio records from the database without empty image elements', function () {
    $blog = Blog::factory()->create([
        'title' => 'Database-backed blog post',
        'content' => 'A sample article summary.',
        'image_path' => null,
    ]);
    $technology = Technology::factory()->create(['name' => 'Laravel']);
    $secondTechnology = Technology::factory()->create(['name' => 'React']);
    $portfolio = Portfolio::factory()->create([
        'title' => 'Database-backed project',
        'image_path' => null,
    ]);
    $portfolio->technologies()->attach([$technology->id, $secondTechnology->id]);

    $this->get('/home')
        ->assertOk()
        ->assertSee('Database-backed blog post')
        ->assertSee('A sample article summary.')
        ->assertSee($blog->category->name)
        ->assertSee('Database-backed project')
        ->assertSee($technology->name)
        ->assertSee($secondTechnology->name)
        ->assertDontSee('alt="Database-backed blog post"', false)
        ->assertDontSee('alt="Database-backed project"', false);
});

it('places the blog category badge immediately before its view link', function () {
    $category = Category::factory()->create(['name' => 'Visible Category Badge']);
    $blog = Blog::factory()->create([
        'title' => 'Category Placement Blog',
        'category_id' => $category->id,
    ]);
    BlogComment::factory()->for($blog)->create();

    $this->get(route('blog.index'))
        ->assertOk()
        ->assertSeeInOrder([
            $blog->title,
            $category->name,
            '1 comment',
            'Read More',
        ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('1 comment');
});

it('limits homepage previews to three blogs and portfolio projects', function () {
    foreach (range(1, 4) as $number) {
        Blog::factory()->create([
            'title' => 'Homepage blog '.$number,
            'published_at' => sprintf('2030-01-%02d', 6 - $number),
        ]);
        Portfolio::factory()->create([
            'title' => 'Homepage project '.$number,
            'created_at' => sprintf('2030-01-%02d 00:00:00', $number),
        ]);
    }

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Homepage blog 1')
        ->assertSee('Homepage blog 2')
        ->assertSee('Homepage blog 3')
        ->assertDontSee('Homepage blog 4')
        ->assertSeeInOrder([
            'Homepage project 4',
            'Homepage project 3',
            'Homepage project 2',
        ])
        ->assertDontSee('Homepage project 1');

    $this->get(route('blog.index'))
        ->assertOk()
        ->assertSee('Homepage blog 4');

    $this->get(route('portfolio.index'))
        ->assertOk()
        ->assertSee('Homepage project 4');
});

it('renders database-backed blog and portfolio detail pages', function () {
    $blog = Blog::factory()->create([
        'title' => 'Stored blog post',
        'content' => 'This blog post came from the database.',
        'image_path' => null,
    ]);
    $portfolio = Portfolio::factory()->create([
        'title' => 'Stored project',
        'description' => 'This project came from the database.',
        'image_path' => null,
    ]);

    $this->get(route('blog.show', $blog))
        ->assertOk()
        ->assertSee('Back to Home')
        ->assertSee('This blog post came from the database.');

    $this->get(route('portfolio.show', $portfolio))
        ->assertOk()
        ->assertSee('Back to Home')
        ->assertSee('This project came from the database.');
});

it('truncates portfolio descriptions in cards while showing the full text on detail pages', function () {
    $description = str_repeat('A', 180).' hidden full description';
    $portfolio = Portfolio::factory()->create(['description' => $description]);

    $this->get(route('portfolio.index'))
        ->assertOk()
        ->assertSee(str_repeat('A', 177).'...')
        ->assertDontSee('hidden full description');

    $this->get(route('portfolio.show', $portfolio))
        ->assertOk()
        ->assertSee($description);
});

it('lists every blog and portfolio record on their respective pages', function () {
    $firstBlog = Blog::factory()->create(['title' => 'First listed blog post']);
    $secondBlog = Blog::factory()->create(['title' => 'Second listed blog post']);
    $firstPortfolio = Portfolio::factory()->create(['title' => 'First listed project']);
    $secondPortfolio = Portfolio::factory()->create(['title' => 'Second listed project']);

    $this->get(route('blog.index'))
        ->assertOk()
        ->assertSee($firstBlog->title)
        ->assertSee($secondBlog->title)
        ->assertSee('<nav', false)
        ->assertSee('href="'.route('home').'#blog"', false)
        ->assertSee('href="'.route('home').'#portfolio"', false)
        ->assertSee('Back to Home')
        ->assertSee('All rights reserved.');

    $this->get(route('portfolio.index'))
        ->assertOk()
        ->assertSee($firstPortfolio->title)
        ->assertSee($secondPortfolio->title)
        ->assertSee('<nav', false)
        ->assertSee('href="'.route('home').'#blog"', false)
        ->assertSee('href="'.route('home').'#portfolio"', false)
        ->assertSee('Back to Home')
        ->assertSee('All rights reserved.');
});

it('seeds supported content and assigns one to three technologies per project', function () {
    $legacyCategory = Category::factory()->create(['name' => 'Travel']);
    $blog = Blog::factory()->create([
        'category_id' => $legacyCategory->id,
    ]);
    BlogComment::factory()->for($blog)->create(['comment' => 'An existing comment.']);
    $legacyTechnology = Technology::factory()->create(['name' => 'Vue']);
    $preservedTechnology = Technology::factory()->create(['name' => 'React']);
    $portfolio = Portfolio::factory()->create();
    $portfolio->technologies()->attach([$legacyTechnology->id, $preservedTechnology->id]);

    fake()->seed(1234);

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseCount('blogs', 48);
    $this->assertDatabaseCount('portfolios', 48);
    $this->assertDatabaseCount('categories', 4);
    $this->assertDatabaseCount('technologies', 11);
    expect(Blog::query()->whereNull('image_path')->count())->toBe(48)
        ->and(Portfolio::query()->whereNull('image_path')->count())->toBe(48);
    expect(Blog::query()->withCount('comments')->pluck('comments_count')->every(
        fn (int $count): bool => $count >= 3 && $count <= 6
    ))->toBeTrue();
    expect(Category::query()->pluck('name')->all())->toContain('Education', 'Health', 'Business', 'Technology')
        ->and($blog->fresh('category')->category->name)->not->toBe('Travel')
        ->and(Category::query()->whereDoesntHave('blogs')->exists())->toBeFalse();
    expect(Portfolio::query()->whereDoesntHave('technologies')->exists())->toBeFalse();
    expect(Portfolio::query()->withCount('technologies')->pluck('technologies_count')->every(
        fn (int $count): bool => $count >= 1 && $count <= 3
    ))->toBeTrue();
    expect(Technology::query()->pluck('name')->all())->toContain(
        'Laravel',
        'Python',
        'Java',
        'C++',
        'Tailwind CSS',
        'Bootstrap',
        'React',
        'Django',
        'Flutter',
        'Swift',
        'Flask',
    );
    expect($portfolio->fresh('technologies')->technologies->pluck('name')->all())
        ->toContain('React')
        ->not->toContain('Vue');
});
