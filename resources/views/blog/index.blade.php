@extends('components.layout')

@section('title', 'Blog | Mark Maramis')

@section('content')
    <section class="mx-auto flex max-w-6xl flex-col gap-8 px-6 py-16 md:py-20">
        <a
            href="{{ route('home') }}"
            class="self-start font-medium text-forest underline decoration-sage-deep underline-offset-4 hover:decoration-clay"
        >
            Back to Home
        </a>

        <div class="flex flex-col gap-3">
            <h1 class="text-3xl font-bold tracking-tight text-forest-dark">Blog</h1>
            <p class="max-w-2xl text-muted">Thoughts on technology, learning, and student life:</p>
        </div>

        @if (session('status'))
            <p class="rounded-lg border border-sage-deep bg-paper p-4 text-forest-dark">{{ session('status') }}</p>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-xl font-semibold text-forest-dark">Blog Posts</h2>
            <a href="{{ route('blog.create') }}" class="rounded-lg bg-forest-dark px-4 py-2 font-medium text-cream hover:bg-forest">
                Create Blog Post
            </a>
        </div>

        <form method="GET" action="{{ route('blog.index') }}" class="grid gap-4 rounded-2xl border border-sage-deep bg-paper p-5 md:grid-cols-4">
            <label class="flex flex-col gap-2 text-sm font-medium text-forest-dark md:col-span-2">
                Search title, content, or category
                <input
                    type="search"
                    name="search"
                    value="{{ request('search') }}"
                    class="rounded-lg border border-sage-deep bg-cream px-3 py-2"
                >
            </label>
            <label class="flex flex-col gap-2 text-sm font-medium text-forest-dark">
                Sort by
                <select name="sort" class="rounded-lg border border-sage-deep bg-cream px-3 py-2">
                    <option value="published_at" @selected(request('sort', 'published_at') === 'published_at')>Publication date</option>
                    <option value="title" @selected(request('sort') === 'title')>Title</option>
                </select>
            </label>
            <label class="flex flex-col gap-2 text-sm font-medium text-forest-dark">
                Direction
                <select name="direction" class="rounded-lg border border-sage-deep bg-cream px-3 py-2">
                    <option value="desc" @selected(request('direction', 'desc') === 'desc')>Descending</option>
                    <option value="asc" @selected(request('direction') === 'asc')>Ascending</option>
                </select>
            </label>
            <div class="flex flex-wrap items-center gap-4 md:col-span-4">
                <button type="submit" class="rounded-md bg-forest-dark px-3 py-1.5 text-sm font-medium text-cream hover:bg-forest">Apply filters</button>
                <a href="{{ route('blog.index') }}" class="font-medium text-forest underline decoration-sage-deep underline-offset-4">Clear filters</a>
            </div>
        </form>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($blogs as $blog)
                <x-blog-card :blog="$blog" />
            @empty
                <p class="text-muted">No blog posts match your search.</p>
            @endforelse
        </div>

        {{ $blogs->links('pagination.forest') }}
    </section>
@endsection
