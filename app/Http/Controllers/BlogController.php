<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveBlogRequest;
use App\Models\Blog;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class BlogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'sort' => ['nullable', Rule::in(['title', 'published_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);
        $search = trim($filters['search'] ?? '');
        $sort = $filters['sort'] ?? 'published_at';
        $direction = $filters['direction'] ?? 'desc';

        $blogs = Blog::query()
            ->with('category')
            ->withCount('comments')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.$search.'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('title', 'like', $term)
                        ->orWhere('content', 'like', $term)
                        ->orWhereHas('category', function (Builder $categoryQuery) use ($term): void {
                            $categoryQuery->where('name', 'like', $term);
                        });
                });
            })
            ->orderBy($sort, $direction)
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();

        return view('blog.index', [
            'blogs' => $blogs,
            'blog' => new Blog,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('blog.create', [
            'blog' => new Blog,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function store(SaveBlogRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $image = $request->file('image');
        unset($validated['image'], $validated['remove_image']);

        $blog = new Blog;
        $validated['slug'] = $this->uniqueSlug($blog, $validated['title']);
        $validated['author'] = fake()->name();
        $validated['published_at'] = now()->toDateString();
        $validated['short_desc'] = Str::limit($validated['content'], 1000, '');

        if ($image !== null) {
            $validated['image_path'] = $this->storeImage($image, 'blog-covers');
        }

        try {
            $blog->fill($validated);
            $blog->save();
        } catch (Throwable $exception) {
            if ($image !== null && isset($validated['image_path'])) {
                $this->deleteImage($validated['image_path']);
            }

            throw $exception;
        }

        return redirect()
            ->route('blog.show', $blog)
            ->with('status', 'Blog post created successfully.');
    }

    public function show(Blog $blog): View
    {
        $blog->load('category');
        $comments = $blog->comments()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'comments_page');

        return view('blog.show', [
            'blog' => $blog,
            'comments' => $comments,
        ]);
    }

    public function edit(Blog $blog): View
    {
        return view('blog.edit', [
            'blog' => $blog,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function update(SaveBlogRequest $request, Blog $blog): RedirectResponse
    {
        $validated = $request->validated();
        $image = $request->file('image');
        $previousImagePath = $blog->image_path;
        $removeImage = $request->boolean('remove_image');
        unset($validated['image'], $validated['remove_image']);

        $validated['slug'] = $this->uniqueSlug($blog, $validated['title']);
        $validated['short_desc'] = Str::limit($validated['content'], 1000, '');

        if ($image !== null) {
            $validated['image_path'] = $this->storeImage($image, 'blog-covers');
        } elseif ($removeImage) {
            $validated['image_path'] = null;
        }

        try {
            $blog->fill($validated);
            $blog->save();
        } catch (Throwable $exception) {
            if ($image !== null && isset($validated['image_path'])) {
                $this->deleteImage($validated['image_path']);
            }

            throw $exception;
        }

        if ($image !== null || $removeImage) {
            $this->deleteImage($previousImagePath);
        }

        return redirect()
            ->route('blog.show', $blog)
            ->with('status', 'Blog post updated successfully.');
    }

    public function destroy(Blog $blog): RedirectResponse
    {
        $imagePath = $blog->image_path;
        $blog->delete();
        $this->deleteImage($imagePath);

        return redirect()
            ->route('blog.index')
            ->with('status', 'Blog post deleted successfully.');
    }
}
