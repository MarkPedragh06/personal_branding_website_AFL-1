<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

abstract class Controller
{
    protected function uniqueSlug(Model $model, string $title): string
    {
        $baseSlug = Str::slug($title);
        $baseSlug = $baseSlug !== '' ? $baseSlug : 'content';
        $slug = $baseSlug;
        $suffix = 2;

        do {
            $query = $model->newQuery()->where('slug', $slug);

            if ($model->exists) {
                $query->where($model->getKeyName(), '<>', $model->getKey());
            }

            if (! $query->exists()) {
                return $slug;
            }

            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        } while (true);
    }

    protected function storeImage(UploadedFile $image, string $directory): string
    {
        $path = $image->store($directory, 'public');

        if ($path === false) {
            throw new RuntimeException('The uploaded image could not be stored.');
        }

        return $path;
    }

    protected function deleteImage(?string $path): void
    {
        if ($path === null || ! Storage::disk('public')->exists($path)) {
            return;
        }

        if (! Storage::disk('public')->delete($path)) {
            Log::warning('Unable to delete a content image from public storage.', [
                'path' => $path,
            ]);
        }
    }
}
