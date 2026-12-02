<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavePortfolioRequest;
use App\Models\Portfolio;
use App\Models\Technology;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class PortfolioController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'sort' => ['nullable', Rule::in(['title', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);
        $search = trim($filters['search'] ?? '');
        $sort = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? 'desc';

        $portfolios = Portfolio::query()
            ->with('technologies')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.$search.'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('title', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhereHas('technologies', function (Builder $technologyQuery) use ($term): void {
                            $technologyQuery->where('name', 'like', $term);
                        });
                });
            })
            ->orderBy($sort, $direction)
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();

        return view('portfolio.index', ['portfolios' => $portfolios]);
    }

    public function create(): View
    {
        return view('portfolio.create', [
            'portfolio' => new Portfolio,
            'technologies' => Technology::query()->orderBy('name')->get(),
        ]);
    }

    public function store(SavePortfolioRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $image = $request->file('image');
        $technologyIds = $validated['technology_ids'];
        unset($validated['image'], $validated['remove_image'], $validated['technology_ids']);

        $portfolio = new Portfolio;
        $validated['slug'] = $this->uniqueSlug($portfolio, $validated['title']);

        if ($image !== null) {
            $validated['image_path'] = $this->storeImage($image, 'portfolio-images');
        }

        try {
            DB::transaction(function () use ($portfolio, $validated, $technologyIds): void {
                $portfolio->fill($validated);
                $portfolio->save();
                $portfolio->technologies()->sync($technologyIds);
            });
        } catch (Throwable $exception) {
            if ($image !== null && isset($validated['image_path'])) {
                $this->deleteImage($validated['image_path']);
            }

            throw $exception;
        }

        return redirect()
            ->route('portfolio.show', $portfolio)
            ->with('status', 'Portfolio project created successfully.');
    }

    public function show(Portfolio $portfolio): View
    {
        $portfolio->load('technologies');

        return view('portfolio.show', ['portfolio' => $portfolio]);
    }

    public function edit(Portfolio $portfolio): View
    {
        $portfolio->load('technologies');

        return view('portfolio.edit', [
            'portfolio' => $portfolio,
            'technologies' => Technology::query()->orderBy('name')->get(),
        ]);
    }

    public function update(SavePortfolioRequest $request, Portfolio $portfolio): RedirectResponse
    {
        $validated = $request->validated();
        $image = $request->file('image');
        $previousImagePath = $portfolio->image_path;
        $removeImage = $request->boolean('remove_image');
        $technologyIds = $validated['technology_ids'];
        unset($validated['image'], $validated['remove_image'], $validated['technology_ids']);

        $validated['slug'] = $this->uniqueSlug($portfolio, $validated['title']);

        if ($image !== null) {
            $validated['image_path'] = $this->storeImage($image, 'portfolio-images');
        } elseif ($removeImage) {
            $validated['image_path'] = null;
        }

        try {
            DB::transaction(function () use ($portfolio, $validated, $technologyIds): void {
                $portfolio->fill($validated);
                $portfolio->save();
                $portfolio->technologies()->sync($technologyIds);
            });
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
            ->route('portfolio.show', $portfolio)
            ->with('status', 'Portfolio project updated successfully.');
    }

    public function destroy(Portfolio $portfolio): RedirectResponse
    {
        $imagePath = $portfolio->image_path;
        $portfolio->delete();
        $this->deleteImage($imagePath);

        return redirect()
            ->route('portfolio.index')
            ->with('status', 'Portfolio project deleted successfully.');
    }
}
