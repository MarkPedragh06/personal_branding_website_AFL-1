<?php

use App\Models\Blog;
use App\Models\Portfolio;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('the root route displays the welcome page and links to the homepage', function () {
    $response = $this->get('/');

    $response
        ->assertOk()
        ->assertSee('Welcome To My Website')
        ->assertSee('href="'.route('home').'"', false);
});

test('the homepage renders the introduction and content sections', function () {
    $response = $this->get('/home');

    $response
        ->assertOk()
        ->assertSee('Mark Pedragh Andreas Moses Maramis')
        ->assertSee('About me')
        ->assertSee('Portfolio')
        ->assertSee('Blog')
        ->assertSee('href="'.route('about').'"', false)
        ->assertSee('Read More About Me!')
        ->assertSee('src="'.asset('images/blog/home/mark_pasfoto.jpg').'"', false)
        ->assertSee('alt="Portrait of Mark Maramis"', false)
        ->assertSee('No portfolio projects yet.')
        ->assertSee('No blog posts yet.')
        ->assertSee('href="'.route('home').'#portfolio"', false)
        ->assertSee('href="'.route('home').'#blog"', false)
        ->assertSee('href="'.route('portfolio.index').'"', false)
        ->assertSee('href="'.route('blog.index').'"', false)
        ->assertSee('View All Projects')
        ->assertSee('View All Blog Posts');
});

test('the homepage contact section links to LinkedIn', function () {
    $response = $this->get('/home');

    $response
        ->assertOk()
        ->assertSee('LinkedIn:')
        ->assertSee('href="https://www.linkedin.com/in/mark-maramis-31405237b/"', false);
});

test('blog detail pages show the full blog content', function () {
    $blog = Blog::factory()->create([
        'id' => 1,
        'content' => 'The most popular and widely used PHP frameworks.',
        'short_desc' => 'To learn it faster.',
    ]);

    $this->get(route('blog.show', $blog))
        ->assertOk()
        ->assertSee('most popular and widely used PHP frameworks')
        ->assertDontSee('To learn it faster');
});

test('the about page shows the extended biography', function () {
    $this->get('/about')
        ->assertOk()
        ->assertSee('href="'.route('home').'"', false)
        ->assertSee('Back to home')
        ->assertSee('Education')
        ->assertSee('Aspiration');
});

test('site pages render the shared navigation and footer', function () {
    $blog = Blog::factory()->create(['id' => 1]);
    $portfolio = Portfolio::factory()->create(['id' => 1]);

    foreach ([
        '/home',
        '/about',
        route('portfolio.index'),
        route('blog.index'),
        route('portfolio.show', $portfolio),
        route('blog.show', $blog),
    ] as $url) {
        $response = $this->get($url);

        $response
            ->assertOk()
            ->assertSee('<nav', false)
            ->assertSee('Mark Maramis')
            ->assertSee('All rights reserved.');
    }
});

test('the portfolio index route displays the portfolio listing', function () {
    $this->get(route('portfolio.index'))
        ->assertOk()
        ->assertSee('Portfolio');
});

test('portfolio details return to the portfolio section on the homepage', function () {
    $portfolio = Portfolio::factory()->create(['id' => 1]);
    $response = $this->get(route('portfolio.show', $portfolio));

    $response
        ->assertOk()
        ->assertSee('href="'.route('portfolio.index').'"', false)
        ->assertSee('Back To Portfolio');
});
