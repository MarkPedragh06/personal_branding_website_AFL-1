@extends('components.layout')

@section('title'){{ $portfolio->title . ' | Mark Maramis' }}@endsection
@section('description'){{ $portfolio->description }}@endsection

@section('content')
    <section class="bg-gradient-to-br from-sage/50 via-cream to-clay-soft/40">
        <div class="mx-auto max-w-6xl px-6 py-10 md:py-14">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-3 text-sm">
                <a href="{{ route('home') }}" class="font-medium text-forest underline decoration-sage-deep underline-offset-4 hover:decoration-clay">
                    Back to Home
                </a>
                <span aria-hidden="true" class="text-muted">/</span>
                <a href="{{ route('portfolio.index') }}" class="font-medium text-forest underline decoration-sage-deep underline-offset-4 hover:decoration-clay">
                    Portfolio
                </a>
            </nav>

            @if (session('status'))
                <p role="status" class="mt-6 rounded-xl border border-sage-deep bg-paper p-4 text-forest-dark shadow-sm">
                    {{ session('status') }}
                </p>
            @endif

            <article class="mt-8">
                <header class="rounded-3xl border border-sage-deep bg-paper p-6 shadow-sm sm:p-10">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-clay">Portfolio project</p>
                    <h1 class="mt-3 max-w-4xl text-4xl font-bold leading-tight tracking-tight text-forest-dark sm:text-5xl">
                        {{ $portfolio->title }}
                    </h1>
                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <span class="rounded-full bg-sage px-4 py-1.5 text-sm font-medium text-forest-dark">
                            Project overview
                        </span>
                        <span class="text-sm text-muted">
                            Added <time datetime="{{ $portfolio->created_at->toDateString() }}">
                                {{ $portfolio->created_at->format('F j, Y') }}
                            </time>
                        </span>
                    </div>
                    <div class="mt-6 h-1 w-20 rounded-full bg-clay"></div>
                </header>

                @if ($portfolio->image_path)
                    <figure class="mt-6 overflow-hidden rounded-3xl border border-sage-deep bg-paper shadow-md">
                        <img
                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($portfolio->image_path) }}"
                            alt="{{ $portfolio->title }}"
                            class="aspect-[16/8] w-full object-cover"
                        >
                    </figure>
                @endif

                <div class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem] lg:items-start">
                    <section aria-label="Project overview" class="rounded-3xl border border-sage-deep bg-paper p-6 shadow-sm sm:p-10">
                        <div class="flex items-center gap-3">
                            <span aria-hidden="true" class="h-8 w-1 rounded-full bg-clay"></span>
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-clay">About the project</p>
                        </div>
                        <p class="mt-6 whitespace-pre-line text-base leading-8 text-ink sm:text-lg">
                            {{ $portfolio->description }}
                        </p>
                    </section>

                    <aside class="flex flex-col gap-5">
                        <section class="rounded-3xl border border-sage-deep bg-paper p-6 shadow-sm">
                            <h2 class="text-lg font-semibold text-forest-dark">Technologies used</h2>
                            <div class="mt-4 flex flex-wrap gap-2">
                                @forelse ($portfolio->technologies as $technology)
                                    <span class="rounded-full bg-clay-soft px-3 py-1.5 text-sm font-medium text-forest-dark">
                                        {{ $technology->name }}
                                    </span>
                                @empty
                                    <p class="text-sm text-muted">No technologies listed.</p>
                                @endforelse
                            </div>
                        </section>

                        <section class="rounded-3xl border border-sage-deep bg-paper p-6 shadow-sm">
                            <h2 class="text-lg font-semibold text-forest-dark">Manage project</h2>
                            <div class="mt-4 flex flex-wrap gap-3">
                                <a
                                    href="{{ route('portfolio.edit', $portfolio) }}"
                                    class="rounded-lg border border-sage-deep px-4 py-2 text-sm font-medium text-forest transition hover:bg-sage"
                                >
                                    Edit Project
                                </a>
                                <form
                                    method="POST"
                                    action="{{ route('portfolio.destroy', $portfolio) }}"
                                    onsubmit="return confirm('Delete this portfolio project?')"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="rounded-lg border border-red-300 px-4 py-2 text-sm font-medium text-red-700 transition hover:bg-red-50"
                                    >
                                        Delete Project
                                    </button>
                                </form>
                            </div>
                        </section>
                    </aside>
                </div>
            </article>
        </div>
    </section>
@endsection
