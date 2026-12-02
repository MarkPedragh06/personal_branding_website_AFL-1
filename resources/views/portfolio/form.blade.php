<form
    method="POST"
    action="{{ $portfolio->exists ? route('portfolio.update', $portfolio) : route('portfolio.store') }}"
    enctype="multipart/form-data"
    class="flex flex-col gap-6 rounded-2xl border border-sage-deep bg-paper p-6"
>
    @csrf
    @if ($portfolio->exists)
        @method('PUT')
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-red-300 bg-red-50 p-4 text-red-800">
            <p class="font-semibold">Please correct the following:</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <label class="flex flex-col gap-2 font-medium text-forest-dark">
        Project title
        <input name="title" value="{{ old('title', $portfolio->title) }}" required maxlength="255" class="rounded-lg border border-sage-deep bg-cream px-3 py-2">
    </label>

    <label class="flex flex-col gap-2 font-medium text-forest-dark">
        Project description
        <textarea name="description" rows="8" required class="rounded-lg border border-sage-deep bg-cream px-3 py-2">{{ old('description', $portfolio->description) }}</textarea>
        <span class="text-sm font-normal text-muted">Maximum 255 words.</span>
    </label>

    <fieldset class="flex flex-col gap-3">
        <legend class="font-medium text-forest-dark">Technologies used</legend>
        <p class="text-sm text-muted">Choose one or more technologies used on this project.</p>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($technologies as $technology)
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-sage-deep bg-cream p-3 transition hover:border-forest has-[:checked]:border-forest has-[:checked]:bg-sage/50">
                    <input
                        type="checkbox"
                        name="technology_ids[]"
                        value="{{ $technology->id }}"
                        @checked(in_array($technology->id, (array) old('technology_ids', $portfolio->technologies->modelKeys())))
                        class="size-4 rounded accent-forest focus:ring-2 focus:ring-sage"
                    >
                    <span class="font-medium text-forest-dark">{{ $technology->name }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <label class="flex flex-col gap-2 font-medium text-forest-dark">
        Project image <span class="text-sm font-normal text-muted">JPEG, PNG, or WebP; up to 5 MB. Optional.</span>
        <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="rounded-lg border border-sage-deep bg-cream px-3 py-2">
    </label>

    @if ($portfolio->image_path)
        <img
            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($portfolio->image_path) }}"
            alt="Current image for {{ $portfolio->title }}"
            class="max-h-64 w-fit rounded-lg object-cover"
        >
        @if ($portfolio->exists)
            <label class="flex items-center gap-2 text-sm text-forest-dark">
                <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image')) class="size-4 rounded accent-forest focus:ring-2 focus:ring-sage">
                <span>Remove current image</span>
            </label>
        @endif
    @endif

    <button type="submit" class="self-start rounded-lg bg-forest-dark px-5 py-3 font-medium text-cream hover:bg-forest">
        {{ $portfolio->exists ? 'Save Changes' : 'Create Portfolio Project' }}
    </button>
</form>
