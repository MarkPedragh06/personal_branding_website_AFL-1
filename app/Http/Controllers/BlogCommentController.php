<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBlogCommentRequest;
use App\Models\Blog;
use Illuminate\Http\RedirectResponse;

class BlogCommentController extends Controller
{
    public function store(StoreBlogCommentRequest $request, Blog $blog): RedirectResponse
    {
        $blog->comments()->create([
            'name' => 'Anonymous',
            'comment' => $request->validated('comment'),
        ]);

        return redirect()
            ->to(route('blog.show', $blog).'#comments')
            ->with('status', 'Your comment was posted anonymously.');
    }
}
