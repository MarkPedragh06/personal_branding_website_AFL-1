<?php

use App\Models\Blog;
use App\Models\Category;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

it('renders public create and edit forms', function () {
    $category = Category::factory()->create();
    $blog = Blog::factory()->create([
        'category_id' => $category->id,
        'image_path' => 'blog-covers/current.jpg',
    ]);

    $this->get(route('blog.create'))
        ->assertOk()
        ->assertSee('Create Blog Post')
        ->assertSee('<select name="category_id"', false)
        ->assertSee('Choose a category')
        ->assertDontSee('name="remove_image"', false)
        ->assertDontSee('Publication date')
        ->assertDontSee('Short description');

    $this->get(route('blog.edit', $blog))
        ->assertOk()
        ->assertSee('Edit Blog Post')
        ->assertSee('<select name="category_id"', false)
        ->assertSee('name="remove_image"', false)
        ->assertSee('Remove current image')
        ->assertSee($blog->title)
        ->assertDontSee('Publication date')
        ->assertDontSee('Short description');

    $this->get(route('blog.index'))
        ->assertOk()
        ->assertSee('Blog Posts')
        ->assertSee('Create Blog Post')
        ->assertSee('href="'.route('blog.create').'"', false)
        ->assertDontSee('Blog title')
        ->assertSee('Read More')
        ->assertDontSee('Edit Blog')
        ->assertDontSee('Delete Blog')
        ->assertDontSee('href="'.route('blog.edit', $blog).'"', false)
        ->assertDontSee('action="'.route('blog.destroy', $blog).'"', false)
        ->assertDontSee('Article');

    $this->get(route('blog.show', $blog))
        ->assertOk()
        ->assertSee('Edit Blog')
        ->assertSee('Delete Blog')
        ->assertSee('href="'.route('blog.edit', $blog).'"', false)
        ->assertSee('action="'.route('blog.destroy', $blog).'"', false);
});

it('allows visitors to create a blog post with an automatic slug, author, and cover image', function () {
    Storage::fake('public');
    $category = Category::factory()->create();
    $publicationDate = Carbon::parse('2030-04-05 12:00:00');
    $this->travelTo($publicationDate);

    $response = $this->post(route('blog.store'), [
        'title' => 'A New Blog Post',
        'content' => 'The complete article content.',
        'category_id' => $category->id,
        'author' => 'This submitted author is ignored',
        'image' => UploadedFile::fake()->image('cover.png')->size(5120),
    ]);

    $blog = Blog::query()->firstOrFail();

    $response->assertRedirect(route('blog.show', $blog));
    expect($blog->slug)->toBe('a-new-blog-post')
        ->and($blog->published_at->toDateString())->toBe($publicationDate->toDateString())
        ->and($blog->short_desc)->toBe('The complete article content.')
        ->and($blog->author)->not->toBe('This submitted author is ignored')
        ->and($blog->category->is($category))->toBeTrue();
    Storage::disk('public')->assertExists($blog->image_path);
});

it('validates required blog fields and rejects unsupported images', function () {
    $response = $this->post(route('blog.store'), [
        'title' => '',
        'content' => '',
        'category_id' => 999,
        'image' => UploadedFile::fake()->create('payload.txt', 10, 'text/plain'),
    ]);

    $response
        ->assertSessionHasErrors(['title', 'content', 'category_id', 'image']);

    $category = Category::factory()->create();

    $this->post(route('blog.store'), [
        'title' => 'Oversized Cover Image',
        'content' => 'A sample article.',
        'category_id' => $category->id,
        'image' => UploadedFile::fake()->image('oversized-cover.png')->size(5121),
    ])->assertSessionHasErrors(['image']);

    $this->assertDatabaseCount('blogs', 0);
});

it('limits blog content to 255 words and preserves over-limit input for editing', function () {
    $category = Category::factory()->create();
    $withinLimit = implode(' ', array_fill(0, 255, 'word'));
    $overLimit = $withinLimit.' extra';

    $this->post(route('blog.store'), [
        'title' => 'Within Word Limit',
        'content' => $withinLimit,
        'category_id' => $category->id,
    ])->assertRedirect();

    $this->assertDatabaseHas('blogs', ['content' => $withinLimit]);

    $this->from(route('blog.create'))
        ->followingRedirects()
        ->post(route('blog.store'), [
            'title' => 'Over Word Limit',
            'content' => $overLimit,
            'category_id' => $category->id,
        ])
        ->assertOk()
        ->assertSee('Create Blog Post')
        ->assertSee($overLimit)
        ->assertSee('The content must not exceed 255 words.');

    $this->assertDatabaseCount('blogs', 1);
});

it('removes a blog image when requested while editing', function () {
    Storage::fake('public');
    $category = Category::factory()->create();
    $oldImage = 'blog-covers/removable.jpg';
    Storage::disk('public')->put($oldImage, 'old image');
    $blog = Blog::factory()->create([
        'category_id' => $category->id,
        'image_path' => $oldImage,
    ]);

    $response = $this->put(route('blog.update', $blog), [
        'title' => 'Blog Image Removal',
        'content' => 'Updated content.',
        'category_id' => $category->id,
        'remove_image' => '1',
    ]);

    $blog->refresh();
    $response->assertRedirect(route('blog.show', $blog));
    $this->assertDatabaseHas('blogs', [
        'id' => $blog->id,
        'image_path' => null,
    ]);
    Storage::disk('public')->assertMissing($oldImage);
});

it('updates and deletes a blog post while replacing its uploaded image', function () {
    Storage::fake('public');
    $category = Category::factory()->create();
    $oldImage = 'blog-covers/old.jpg';
    Storage::disk('public')->put($oldImage, 'old image');
    $blog = Blog::factory()->create([
        'title' => 'Original Blog Post',
        'slug' => 'original-blog-post',
        'category_id' => $category->id,
        'image_path' => $oldImage,
    ]);
    $publishedAt = $blog->published_at->toDateString();

    $response = $this->put(route('blog.update', $blog), [
        'title' => 'Updated Blog Post',
        'content' => 'Updated content.',
        'category_id' => $category->id,
        'remove_image' => '1',
        'image' => UploadedFile::fake()->image('replacement.webp'),
    ]);

    $blog->refresh();
    $response->assertRedirect(route('blog.show', $blog));
    expect($blog->slug)->toBe('updated-blog-post')
        ->and($blog->published_at->toDateString())->toBe($publishedAt);
    Storage::disk('public')->assertMissing($oldImage);
    Storage::disk('public')->assertExists($blog->image_path);

    $this->delete(route('blog.destroy', $blog))
        ->assertRedirect(route('blog.index'));

    $this->assertDatabaseMissing('blogs', ['id' => $blog->id]);
    Storage::disk('public')->assertMissing($blog->image_path);
});

it('searches blog content and categories and paginates sorted results with query parameters', function () {
    $category = Category::factory()->create(['name' => 'Technology']);
    $target = Blog::factory()->create([
        'title' => 'Searchable Blog Post',
        'content' => 'This blog post discusses Kubernetes.',
        'category_id' => $category->id,
    ]);
    $otherCategory = Category::factory()->create(['name' => 'Travel']);
    Blog::factory()->create([
        'title' => 'Another Blog Post',
        'content' => 'An unrelated blog post.',
        'category_id' => $otherCategory->id,
    ]);

    $this->get(route('blog.index', ['search' => 'Kubernetes']))
        ->assertOk()
        ->assertSee($target->title)
        ->assertDontSee('Another Blog Post');

    $this->get(route('blog.index', ['search' => 'Searchable Blog Post']))
        ->assertOk()
        ->assertSee($target->title)
        ->assertDontSee('Another Blog Post');

    $this->get(route('blog.index', ['search' => 'Technology']))
        ->assertOk()
        ->assertSee($target->title)
        ->assertDontSee('Another Blog Post');

    Blog::factory()->count(9)->create(['category_id' => $otherCategory->id]);

    $this->get(route('blog.index', ['sort' => 'title', 'direction' => 'asc', 'page' => 2]))
        ->assertOk()
        ->assertSee('sort=title', false)
        ->assertSee('direction=asc', false)
        ->assertSee('page=1', false)
        ->assertSee('aria-label="Pagination Navigation"', false)
        ->assertSee('bg-forest-dark', false)
        ->assertSee('border-sage-deep', false);
});
