@props(['project'])

<article class="overflow-hidden rounded-2xl border border-sage-deep bg-paper shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-md">
    @if ($project->image_path)
        <img
            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($project->image_path) }}"
            alt="{{ $project->title }}"
            class="h-40 w-full object-cover"
            loading="lazy"
        >
    @endif
    <div class="flex flex-col gap-4 p-6">
        <h2 class="text-xl font-semibold text-forest-dark">{{ $project->title }}</h2>
        <p class="text-sm leading-6 text-muted">{{ \Illuminate\Support\Str::limit($project->description, 180) }}</p>
        <div class="flex flex-wrap gap-2">
            @foreach ($project->technologies as $technology)
                <span class="w-fit rounded-full bg-clay-soft px-3 py-1 text-sm text-forest-dark">
                    {{ $technology->name }}
                </span>
            @endforeach
        </div>
        <a href="{{ route('portfolio.show', $project) }}" class="mt-2 font-medium text-forest underline decoration-sage-deep underline-offset-4 hover:decoration-clay">Read More</a>
    </div>
</article>
