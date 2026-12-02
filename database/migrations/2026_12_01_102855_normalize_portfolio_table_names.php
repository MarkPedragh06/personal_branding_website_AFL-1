<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        $this->movePortfolioImages('portofolios', 'portofolio-images', 'portfolio-images');

        Schema::rename('portofolios', 'portfolios');

        Schema::create('portfolio_technologies', function (Blueprint $table): void {
            $table->foreignId('portfolio_id')->constrained('portfolios')->cascadeOnDelete();
            $table->foreignId('technology_id')->constrained()->cascadeOnDelete();
            $table->primary(['portfolio_id', 'technology_id']);
        });

        DB::table('portofolio_technologies')
            ->orderBy('portofolio_id')
            ->orderBy('technology_id')
            ->chunk(500, function (Collection $links): void {
                DB::table('portfolio_technologies')->insert(
                    $links->map(fn (object $link): array => [
                        'portfolio_id' => $link->portofolio_id,
                        'technology_id' => $link->technology_id,
                    ])->all()
                );
            });

        Schema::drop('portofolio_technologies');
    }

    public function down(): void
    {
        $this->movePortfolioImages('portfolios', 'portfolio-images', 'portofolio-images');

        Schema::rename('portfolios', 'portofolios');

        Schema::create('portofolio_technologies', function (Blueprint $table): void {
            $table->foreignId('portofolio_id')->constrained('portofolios')->cascadeOnDelete();
            $table->foreignId('technology_id')->constrained()->cascadeOnDelete();
            $table->primary(['portofolio_id', 'technology_id']);
        });

        DB::table('portfolio_technologies')
            ->orderBy('portfolio_id')
            ->orderBy('technology_id')
            ->chunk(500, function (Collection $links): void {
                DB::table('portofolio_technologies')->insert(
                    $links->map(fn (object $link): array => [
                        'portofolio_id' => $link->portfolio_id,
                        'technology_id' => $link->technology_id,
                    ])->all()
                );
            });

        Schema::drop('portfolio_technologies');
    }

    private function movePortfolioImages(string $table, string $sourceDirectory, string $targetDirectory): void
    {
        $disk = Storage::disk('public');
        $imagePaths = DB::table($table)
            ->where('image_path', 'like', $sourceDirectory.'/%');

        if (! $imagePaths->exists()) {
            return;
        }

        $disk->makeDirectory($targetDirectory);

        $imagePaths
            ->orderBy('id')
            ->chunkById(100, function (Collection $portfolios) use ($disk, $sourceDirectory, $targetDirectory, $table): void {
                foreach ($portfolios as $portfolio) {
                    $sourcePath = $portfolio->image_path;
                    $targetPath = $targetDirectory.'/'.substr($sourcePath, strlen($sourceDirectory) + 1);
                    $sourceExists = $disk->exists($sourcePath);
                    $targetExists = $disk->exists($targetPath);

                    if ($sourceExists && $targetExists) {
                        throw new RuntimeException("Both portfolio image paths exist: {$sourcePath} and {$targetPath}.");
                    }

                    if (! $sourceExists && ! $targetExists) {
                        throw new RuntimeException("Portfolio image is missing from public storage: {$sourcePath}.");
                    }

                    if ($sourceExists && ! $disk->move($sourcePath, $targetPath)) {
                        throw new RuntimeException("Unable to move portfolio image from {$sourcePath} to {$targetPath}.");
                    }

                    DB::table($table)
                        ->where('id', $portfolio->id)
                        ->update(['image_path' => $targetPath]);
                }
            });

        if ($disk->directoryExists($sourceDirectory)
            && $disk->allFiles($sourceDirectory) === []
            && $disk->allDirectories($sourceDirectory) === []) {
            $disk->deleteDirectory($sourceDirectory);
        }
    }
};
