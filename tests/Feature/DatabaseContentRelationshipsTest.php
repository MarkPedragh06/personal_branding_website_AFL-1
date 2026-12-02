<?php

use App\Models\Blog;
use App\Models\Category;
use App\Models\Portfolio;
use App\Models\Technology;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('associates blog posts with their category', function () {
    $category = Category::create(['name' => 'Technology']);

    $blog = Blog::create([
        'title' => 'Learning Laravel',
        'slug' => 'learning-laravel',
        'image_path' => 'images/blog/laravel.jpg',
        'author' => 'Daniel Hart',
        'published_at' => '2026-11-16',
        'category_id' => $category->id,
        'content' => 'Blog post content.',
        'short_desc' => 'A short blog summary.',
    ]);

    expect($blog->category->is($category))->toBeTrue()
        ->and($category->blogs()->whereKey($blog->getKey())->exists())->toBeTrue();
});

it('associates portfolio projects with their technologies in both directions', function () {
    $firstTechnology = Technology::create(['name' => 'Laravel']);
    $secondTechnology = Technology::create(['name' => 'React']);
    $portfolio = Portfolio::create([
        'title' => 'E-Commerce Website',
        'slug' => 'e-commerce-website',
        'image_path' => 'images/portfolio/ecommerce.jpg',
        'description' => 'An online shopping platform.',
    ]);
    $portfolio->technologies()->attach([$firstTechnology->id, $secondTechnology->id]);

    $this->assertDatabaseHas('portfolio_technologies', [
        'portfolio_id' => $portfolio->id,
        'technology_id' => $firstTechnology->id,
    ]);

    expect($portfolio->technologies->modelKeys())->toEqualCanonicalizing([$firstTechnology->id, $secondTechnology->id])
        ->and($firstTechnology->portfolios()->whereKey($portfolio->getKey())->exists())->toBeTrue()
        ->and($secondTechnology->portfolios()->whereKey($portfolio->getKey())->exists())->toBeTrue();
});
