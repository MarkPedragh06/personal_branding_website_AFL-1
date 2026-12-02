@props(['blog'])

<article class="overflow-hidden rounded-2xl border border-sage-deep bg-paper shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-md">
    @if ($blog->image_path)
        <img
            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($blog->image_path) }}"
            alt="{{ $blog->title }}"
            class="h-48 w-full object-cover"
            loading="lazy"
        >
    @endif
    <div class="flex flex-col gap-3 p-6">
        <p class="text-sm text-muted">{{ $blog->published_at->toDateString() }}</p>
        <h3 class="text-xl font-semibold text-forest-dark">{{ $blog->title }}</h3>
        <p class="text-sm text-muted">By {{ $blog->author }}</p>
        <p class="text-sm leading-6 text-muted">{{ \Illuminate\Support\Str::limit($blog->content, 180) }}</p>
        <ul class="flex flex-wrap gap-2">
            <li class="rounded-full bg-clay-soft px-3 py-1 text-sm text-forest-dark">{{ $blog->category->name }}</li>
        </ul>
        <p class="text-sm text-muted">
            {{ $blog->comments_count }} {{ $blog->comments_count === 1 ? 'comment' : 'comments' }}
        </p>
        <a
            href="{{ route('blog.show', $blog) }}"
            class="mt-2 self-start font-medium text-forest underline decoration-sage-deep underline-offset-4 hover:decoration-clay"
        >
            Read More
        </a>
    </div>
</article>
