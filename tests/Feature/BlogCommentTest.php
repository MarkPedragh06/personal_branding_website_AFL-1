<?php

use App\Models\Blog;
use App\Models\BlogComment;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('allows visitors to post comments anonymously on a blog', function () {
    $blog = Blog::factory()->create();

    $this->post(route('blog.comments.store', $blog), [
        'comment' => 'A helpful article.',
        'name' => 'Submitted Name',
    ])->assertRedirect(route('blog.show', $blog).'#comments');

    $this->post(route('blog.comments.store', $blog), [
        'comment' => 'Thanks for sharing this.',
    ])->assertRedirect(route('blog.show', $blog).'#comments');

    $this->assertDatabaseCount('blog_comments', 2);
    $this->assertDatabaseHas('blog_comments', [
        'blog_id' => $blog->id,
        'name' => 'Anonymous',
        'comment' => 'A helpful article.',
    ]);
    $this->assertDatabaseMissing('blog_comments', ['name' => 'Submitted Name']);

    $this->get(route('blog.show', $blog))
        ->assertOk()
        ->assertSee('Comments (2)')
        ->assertSee('Anonymous')
        ->assertSee('A helpful article.')
        ->assertSee('Thanks for sharing this.');
});

it('rejects empty and overlong comments', function () {
    $blog = Blog::factory()->create();

    $this->from(route('blog.show', $blog))
        ->post(route('blog.comments.store', $blog), ['comment' => ''])
        ->assertRedirect(route('blog.show', $blog))
        ->assertSessionHasErrors(['comment']);

    $this->from(route('blog.show', $blog))
        ->post(route('blog.comments.store', $blog), ['comment' => str_repeat('a', 2001)])
        ->assertRedirect(route('blog.show', $blog))
        ->assertSessionHasErrors(['comment']);

    $this->assertDatabaseCount('blog_comments', 0);
});

it('escapes comment text when displaying it', function () {
    $blog = Blog::factory()->create();
    BlogComment::factory()->for($blog)->create([
        'comment' => '<script>alert(1)</script>',
    ]);

    $this->get(route('blog.show', $blog))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('deletes a blog post and its associated comments together', function () {
    $blog = Blog::factory()->create();
    $comment = BlogComment::factory()->for($blog)->create();

    $this->delete(route('blog.destroy', $blog))
        ->assertRedirect(route('blog.index'));

    $this->assertDatabaseMissing('blog_comments', ['id' => $comment->id]);
});
