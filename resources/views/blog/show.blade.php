@extends('components.layout')

@section('title'){{ $blog->title . ' | Mark Maramis' }}@endsection
@section('description'){{ $blog->content }}@endsection

@section('content')
    <section class="bg-gradient-to-br from-sage/50 via-cream to-clay-soft/40">
        <div class="mx-auto max-w-6xl px-6 py-10 md:py-14">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-3 text-sm">
                <a href="{{ route('home') }}" class="font-medium text-forest underline decoration-sage-deep underline-offset-4 hover:decoration-clay">
                    Back to Home
                </a>
                <span aria-hidden="true" class="text-muted">/</span>
                <a href="{{ route('blog.index') }}" class="font-medium text-forest underline decoration-sage-deep underline-offset-4 hover:decoration-clay">
                    Blog
                </a>
            </nav>

            @if (session('status'))
                <p role="status" class="mt-6 rounded-xl border border-sage-deep bg-paper p-4 text-forest-dark shadow-sm">
                    {{ session('status') }}
                </p>
            @endif

            <article class="mt-8">
                <header class="rounded-3xl border border-sage-deep bg-paper p-6 shadow-sm sm:p-10">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="rounded-full bg-clay-soft px-4 py-1.5 text-sm font-semibold text-forest-dark">
                            {{ $blog->category->name }}
                        </span>
                        <span class="text-sm text-muted">
                            <time datetime="{{ $blog->published_at->toDateString() }}">
                                {{ $blog->published_at->format('F j, Y') }}
                            </time>
                        </span>
                        <span class="text-sm text-muted">By {{ $blog->author }}</span>
                    </div>
                    <p class="mt-7 text-xs font-bold uppercase tracking-[0.2em] text-clay">Blog article</p>
                    <h1 class="mt-3 max-w-4xl text-4xl font-bold leading-tight tracking-tight text-forest-dark sm:text-5xl">
                        {{ $blog->title }}
                    </h1>
                    <div class="mt-6 h-1 w-20 rounded-full bg-clay"></div>
                </header>

                @if ($blog->image_path)
                    <figure class="mt-6 overflow-hidden rounded-3xl border border-sage-deep bg-paper shadow-md">
                        <img
                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($blog->image_path) }}"
                            alt="{{ $blog->title }}"
                            class="aspect-[16/8] w-full object-cover"
                        >
                    </figure>
                @endif

                <div class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem] lg:items-start">
                    <section aria-label="Article content" class="rounded-3xl border border-sage-deep bg-paper p-6 shadow-sm sm:p-10">
                        <div class="flex items-center gap-3">
                            <span aria-hidden="true" class="h-8 w-1 rounded-full bg-clay"></span>
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-clay">The article</p>
                        </div>
                        <div class="mt-6 whitespace-pre-line text-base leading-8 text-ink sm:text-lg">{{ $blog->content }}</div>
                    </section>

                    <aside class="flex flex-col gap-5">
                        <section class="rounded-3xl border border-sage-deep bg-paper p-6 shadow-sm">
                            <h2 class="text-lg font-semibold text-forest-dark">Post details</h2>
                            <dl class="mt-5 flex flex-col gap-4">
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Author</dt>
                                    <dd class="mt-1 font-medium text-forest-dark">{{ $blog->author }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Published</dt>
                                    <dd class="mt-1 font-medium text-forest-dark">{{ $blog->published_at->format('F j, Y') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Conversation</dt>
                                    <dd class="mt-1 font-medium text-forest-dark">{{ $comments->total() }} comments</dd>
                                </div>
                            </dl>
                            <a
                                href="#comments"
                                class="mt-6 inline-flex rounded-lg bg-forest-dark px-4 py-2.5 text-sm font-medium text-cream transition hover:bg-forest"
                            >
                                Join the conversation
                            </a>
                        </section>

                        <section class="rounded-3xl border border-sage-deep bg-paper p-6 shadow-sm">
                            <h2 class="text-lg font-semibold text-forest-dark">Manage post</h2>
                            <div class="mt-4 flex flex-wrap gap-3">
                                <a
                                    href="{{ route('blog.edit', $blog) }}"
                                    class="rounded-lg border border-sage-deep px-4 py-2 text-sm font-medium text-forest transition hover:bg-sage"
                                >
                                    Edit Blog
                                </a>
                                <form method="POST" action="{{ route('blog.destroy', $blog) }}" onsubmit="return confirm('Delete this blog?')">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="rounded-lg border border-red-300 px-4 py-2 text-sm font-medium text-red-700 transition hover:bg-red-50"
                                    >
                                        Delete Blog
                                    </button>
                                </form>
                            </div>
                        </section>
                    </aside>
                </div>
            </article>

            <section id="comments" aria-labelledby="comments-heading" class="mt-12 scroll-mt-24">
                <div class="flex flex-col gap-3 border-b border-sage-deep pb-5 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-clay">Join in</p>
                        <h2 id="comments-heading" class="mt-2 text-3xl font-bold tracking-tight text-forest-dark">
                            Conversation
                        </h2>
                    </div>
                    <p class="text-sm text-muted">Comments ({{ $comments->total() }}) </p>
                </div>

                <div class="mt-6 grid gap-6 lg:grid-cols-2">
                    <form
                        method="POST"
                        action="{{ route('blog.comments.store', $blog) }}"
                        class="flex flex-col gap-4 rounded-3xl border border-sage-deep bg-paper p-6 shadow-sm sm:p-8"
                    >
                        @csrf
                        <div>
                            <h3 class="text-xl font-semibold text-forest-dark">Leave a comment</h3>
                            <p class="mt-1 text-sm text-muted">Your comment will appear as Anonymous.</p>
                        </div>
                        <label for="comment" class="flex flex-col gap-2 font-medium text-forest-dark">
                            Your comment
                            <textarea
                                id="comment"
                                name="comment"
                                rows="6"
                                required
                                maxlength="2000"
                                class="rounded-xl border border-sage-deep bg-cream px-4 py-3 leading-6 focus:border-forest focus:outline-none focus:ring-2 focus:ring-sage"
                            >{{ old('comment') }}</textarea>
                        </label>
                        @error('comment')
                            <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
                        @enderror
                        <p class="text-sm text-muted">Maximum 2,000 characters.</p>
                        <button
                            type="submit"
                            class="inline-flex w-fit rounded-lg bg-forest-dark px-5 py-3 font-medium text-cream transition hover:bg-forest"
                        >
                            Post Comment
                        </button>
                    </form>

                    <div class="flex flex-col gap-4">
                        @forelse ($comments as $comment)
                            <article class="flex flex-col gap-3 rounded-2xl border border-sage-deep border-l-4 border-l-clay bg-paper p-5 shadow-sm">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h3 class="font-semibold text-forest-dark">{{ $comment->name }}</h3>
                                    <time datetime="{{ $comment->created_at->toIso8601String() }}" class="text-sm text-muted">
                                        {{ $comment->created_at->format('M j, Y') }}
                                    </time>
                                </div>
                                <p class="whitespace-pre-wrap leading-7 text-muted">{{ $comment->comment }}</p>
                            </article>
                        @empty
                            <p class="rounded-2xl border border-sage-deep bg-paper p-6 text-muted shadow-sm">
                                No comments yet. Be the first to join the conversation.
                            </p>
                        @endforelse

                        {{ $comments->links('pagination.forest') }}
                    </div>
                </div>
            </section>
        </div>
    </section>
@endsection
