<?php

use App\Models\Portfolio;
use App\Models\Technology;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

it('renders public create and edit forms', function () {
    $technology = Technology::create(['name' => 'Laravel']);
    $secondTechnology = Technology::create(['name' => 'React']);
    $portfolio = Portfolio::factory()->create([
        'image_path' => 'portfolio-images/current.jpg',
    ]);
    $portfolio->technologies()->attach([$technology->id, $secondTechnology->id]);

    $this->get(route('portfolio.create'))
        ->assertOk()
        ->assertSee('Create Portfolio Project')
        ->assertSee('Technologies used')
        ->assertDontSee('name="remove_image"', false)
        ->assertSee('type="checkbox"', false)
        ->assertSee('name="technology_ids[]"', false)
        ->assertDontSee('<select name="technology_ids[]"', false)
        ->assertSee($technology->name)
        ->assertSee($secondTechnology->name);

    $editResponse = $this->get(route('portfolio.edit', $portfolio));

    $editResponse
        ->assertOk()
        ->assertSee('Edit Portfolio Project')
        ->assertSee('Technologies used')
        ->assertSee('name="remove_image"', false)
        ->assertSee('Remove current image')
        ->assertSee('type="checkbox"', false)
        ->assertSee('name="technology_ids[]"', false)
        ->assertSee($portfolio->title)
        ->assertSee((string) $technology->id)
        ->assertSee((string) $secondTechnology->id);

    expect(preg_match_all(
        '/<input\b(?=[^>]*type="checkbox")(?=[^>]*\bchecked\b)[^>]*>/s',
        $editResponse->getContent()
    ))->toBe(2);

    $this->get(route('portfolio.index'))
        ->assertOk()
        ->assertSee('Read More')
        ->assertDontSee('Edit Project')
        ->assertDontSee('Delete Project')
        ->assertDontSee('href="'.route('portfolio.edit', $portfolio).'"', false)
        ->assertDontSee('action="'.route('portfolio.destroy', $portfolio).'"', false);

    $this->get(route('portfolio.show', $portfolio))
        ->assertOk()
        ->assertSee('Technologies used')
        ->assertSee($technology->name)
        ->assertSee($secondTechnology->name)
        ->assertSee('Edit Project')
        ->assertSee('Delete Project')
        ->assertSee('href="'.route('portfolio.edit', $portfolio).'"', false)
        ->assertSee('action="'.route('portfolio.destroy', $portfolio).'"', false);
});

it('allows visitors to create a portfolio project with technologies, a unique slug, and an image', function () {
    Storage::fake('public');
    $firstTechnology = Technology::factory()->create(['name' => 'Laravel']);
    $secondTechnology = Technology::factory()->create(['name' => 'React']);
    Portfolio::factory()->create([
        'title' => 'New Project',
        'slug' => 'new-project',
    ]);

    $response = $this->post(route('portfolio.store'), [
        'title' => 'New Project',
        'description' => 'A newly created portfolio project.',
        'technology_ids' => [$firstTechnology->id, $secondTechnology->id],
        'image' => UploadedFile::fake()->image('project.png')->size(5120),
    ]);

    $portfolio = Portfolio::query()->where('slug', 'new-project-2')->firstOrFail();

    $response->assertRedirect(route('portfolio.show', $portfolio));
    expect($portfolio->technologies->modelKeys())->toEqualCanonicalizing([$firstTechnology->id, $secondTechnology->id]);
    Storage::disk('public')->assertExists($portfolio->image_path);
});

it('requires at least one valid technology when creating a portfolio project', function () {
    $firstTechnology = Technology::factory()->create(['name' => 'Laravel']);

    $this->post(route('portfolio.store'), [
        'title' => 'Incomplete Project',
        'description' => 'A project without selected technologies.',
    ])->assertSessionHasErrors(['technology_ids']);

    $this->post(route('portfolio.store'), [
        'title' => 'Duplicate Technologies Project',
        'description' => 'A project with a duplicate selected technology.',
        'technology_ids' => [$firstTechnology->id, $firstTechnology->id],
    ])->assertSessionHasErrors(['technology_ids.1']);

    $this->post(route('portfolio.store'), [
        'title' => 'Invalid Technology Project',
        'description' => 'A project with a missing technology.',
        'technology_ids' => [999999],
    ])->assertSessionHasErrors(['technology_ids.0']);

    $this->post(route('portfolio.store'), [
        'title' => 'Empty Technologies Project',
        'description' => 'A project without selected technologies.',
        'technology_ids' => [],
    ])->assertSessionHasErrors(['technology_ids']);

    $this->assertDatabaseCount('portfolios', 0);
});

it('rejects portfolio images larger than 5 MB', function () {
    $technology = Technology::factory()->create(['name' => 'Laravel']);

    $this->post(route('portfolio.store'), [
        'title' => 'Oversized Image Project',
        'description' => 'A project with an oversized image.',
        'technology_ids' => [$technology->id],
        'image' => UploadedFile::fake()->image('oversized-project.png')->size(5121),
    ])->assertSessionHasErrors(['image']);

    $this->assertDatabaseCount('portfolios', 0);
});

it('limits project descriptions to 255 words and preserves over-limit input for editing', function () {
    $technology = Technology::factory()->create(['name' => 'Laravel']);
    $withinLimit = implode(' ', array_fill(0, 255, 'word'));
    $overLimit = $withinLimit.' extra';

    $this->post(route('portfolio.store'), [
        'title' => 'Within Word Limit Project',
        'description' => $withinLimit,
        'technology_ids' => [$technology->id],
    ])->assertRedirect();

    $this->assertDatabaseHas('portfolios', ['description' => $withinLimit]);

    $this->from(route('portfolio.create'))
        ->followingRedirects()
        ->post(route('portfolio.store'), [
            'title' => 'Over Word Limit Project',
            'description' => $overLimit,
            'technology_ids' => [$technology->id],
        ])
        ->assertOk()
        ->assertSee('Create Portfolio Project')
        ->assertSee($overLimit)
        ->assertSee('The description must not exceed 255 words.');

    $this->assertDatabaseCount('portfolios', 1);
});

it('removes a portfolio image when requested while editing', function () {
    Storage::fake('public');
    $technology = Technology::factory()->create(['name' => 'Laravel']);
    $oldImage = 'portfolio-images/removable.jpg';
    Storage::disk('public')->put($oldImage, 'old image');
    $portfolio = Portfolio::factory()->create(['image_path' => $oldImage]);
    $portfolio->technologies()->attach($technology);

    $response = $this->put(route('portfolio.update', $portfolio), [
        'title' => 'Portfolio Image Removal',
        'description' => 'Updated project details.',
        'technology_ids' => [$technology->id],
        'remove_image' => '1',
    ]);

    $portfolio->refresh();
    $response->assertRedirect(route('portfolio.show', $portfolio));
    $this->assertDatabaseHas('portfolios', [
        'id' => $portfolio->id,
        'image_path' => null,
    ]);
    Storage::disk('public')->assertMissing($oldImage);
});

it('updates and deletes a portfolio project and its technologies', function () {
    Storage::fake('public');
    $firstTechnology = Technology::factory()->create(['name' => 'Laravel']);
    $secondTechnology = Technology::factory()->create(['name' => 'Python']);
    $thirdTechnology = Technology::factory()->create(['name' => 'React']);
    $oldImage = 'portfolio-images/old.jpg';
    Storage::disk('public')->put($oldImage, 'old image');
    $portfolio = Portfolio::factory()->create([
        'title' => 'Original Project',
        'slug' => 'original-project',
        'image_path' => $oldImage,
    ]);
    $portfolio->technologies()->attach($firstTechnology);

    $response = $this->put(route('portfolio.update', $portfolio), [
        'title' => 'Updated Project',
        'description' => 'Updated project details.',
        'technology_ids' => [$secondTechnology->id, $thirdTechnology->id],
        'remove_image' => '1',
        'image' => UploadedFile::fake()->image('replacement.webp'),
    ]);

    $portfolio->refresh();
    $response->assertRedirect(route('portfolio.show', $portfolio));
    expect($portfolio->slug)->toBe('updated-project')
        ->and($portfolio->technologies->modelKeys())->toEqualCanonicalizing([$secondTechnology->id, $thirdTechnology->id]);
    Storage::disk('public')->assertMissing($oldImage);
    Storage::disk('public')->assertExists($portfolio->image_path);

    $this->delete(route('portfolio.destroy', $portfolio))
        ->assertRedirect(route('portfolio.index'));

    $this->assertDatabaseMissing('portfolios', ['id' => $portfolio->id]);
    Storage::disk('public')->assertMissing($portfolio->image_path);
});

it('searches portfolio descriptions and technologies and paginates sorted results', function () {
    $technology = Technology::factory()->create(['name' => 'Searchable Tech']);
    $target = Portfolio::factory()->create([
        'title' => 'Searchable Project',
        'description' => 'This project demonstrates data visualization.',
    ]);
    $target->technologies()->attach($technology);
    Portfolio::factory()->create([
        'title' => 'Unrelated Project',
        'description' => 'A different project.',
    ]);

    $this->get(route('portfolio.index', ['search' => 'Searchable Tech']))
        ->assertOk()
        ->assertSee($target->title)
        ->assertDontSee('Unrelated Project');

    $this->get(route('portfolio.index', ['search' => 'data visualization']))
        ->assertOk()
        ->assertSee($target->title)
        ->assertDontSee('Unrelated Project');

    Portfolio::factory()->count(8)->create();

    $this->get(route('portfolio.index', ['sort' => 'title', 'direction' => 'asc', 'page' => 2]))
        ->assertOk()
        ->assertSee('sort=title', false)
        ->assertSee('direction=asc', false)
        ->assertSee('aria-label="Pagination Navigation"', false)
        ->assertSee('bg-forest-dark', false)
        ->assertSee('border-sage-deep', false);
});
