<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Media;
use App\Services\FileUploadService;
use Illuminate\Http\Request;

trait HandlesLandingMedia
{
    protected function applyUploadedImages(array $data, Request $request, ?object $model = null, array $map = []): array
    {
        $service = app(FileUploadService::class);

        foreach ($map as $field => $pathField) {
            unset($data[$field]);

            if (! $request->hasFile($field)) {
                continue;
            }

            $oldPath = $model ? data_get($model, $pathField) : null;
            $media = $oldPath
                ? $service->replace($oldPath, $request->file($field), 'landing', 'public')
                : $service->upload($request->file($field), 'landing', 'public');
            $data[$pathField] = $media->path;
        }

        return $data;
    }

    protected function deleteLandingImage(?string $path): void
    {
        if (! $path) {
            return;
        }

        $media = Media::where('path', $path)->first();

        if ($media) {
            app(FileUploadService::class)->delete($media);
        }
    }
}
