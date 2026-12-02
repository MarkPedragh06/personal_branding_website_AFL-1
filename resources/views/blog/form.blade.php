<form
    method="POST"
    action="{{ $blog->exists ? route('blog.update', $blog) : route('blog.store') }}"
    enctype="multipart/form-data"
    class="flex flex-col gap-6 rounded-2xl border border-sage-deep bg-paper p-6"
>
    @csrf
    @if ($blog->exists)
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
        Blog title
        <input name="title" value="{{ old('title', $blog->title) }}" required maxlength="255" class="rounded-lg border border-sage-deep bg-cream px-3 py-2">
    </label>

    <label class="flex flex-col gap-2 font-medium text-forest-dark">
        Blog content
        <textarea name="content" rows="10" required class="rounded-lg border border-sage-deep bg-cream px-3 py-2">{{ old('content', $blog->content) }}</textarea>
        <span class="text-sm font-normal text-muted">Maximum 255 words.</span>
    </label>

    <label class="flex flex-col gap-2 font-medium text-forest-dark">
        Category
        <select name="category_id" required class="rounded-lg border border-sage-deep bg-cream px-3 py-2">
            <option value="">Choose a category</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $blog->category_id) == $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
    </label>

    <label class="flex flex-col gap-2 font-medium text-forest-dark">
        Cover image <span class="text-sm font-normal text-muted">JPEG, PNG, or WebP; up to 5 MB. Optional.</span>
        <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="rounded-lg border border-sage-deep bg-cream px-3 py-2">
    </label>

    @if ($blog->image_path)
        <img
            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($blog->image_path) }}"
            alt="Current cover for {{ $blog->title }}"
            class="max-h-64 w-fit rounded-lg object-cover"
        >
        @if ($blog->exists)
            <label class="flex items-center gap-2 text-sm text-forest-dark">
                <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image')) class="size-4 rounded accent-forest focus:ring-2 focus:ring-sage">
                <span>Remove current image</span>
            </label>
        @endif
    @endif

    <button type="submit" class="self-start rounded-lg bg-forest-dark px-5 py-3 font-medium text-cream hover:bg-forest">
        {{ $blog->exists ? 'Save Changes' : 'Publish Blog Post' }}
    </button>
</form>
