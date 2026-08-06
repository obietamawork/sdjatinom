<?php

namespace App\Services\Media;

use App\Exceptions\ImageProcessingException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

class ContentImageService
{
    public const PROFILES = [
        'posts' => 'content_landscape',
        'announcements' => 'content_landscape',
        'agendas' => 'content_landscape',
        'staff-members' => 'staff_profile',
        'facilities' => 'facility',
        'achievements' => 'achievement',
    ];

    /**
     * @return array<string, mixed>
     *
     * @throws ImageProcessingException
     */
    public function store(UploadedFile $file, string $context): array
    {
        $optimized = $this->optimizer($context)->process($file, $context);

        return $this->attributesFrom($optimized);
    }

    public function delete(Model $model, string $context): void
    {
        $path = $this->imagePath($model);

        if (! $path) {
            return;
        }

        $this->deletePath($path, $context);
    }

    public function deletePath(?string $path, string $context): void
    {
        if (! $path) {
            return;
        }

        try {
            $this->optimizer($context)->delete($path);
        } catch (\Throwable $e) {
            Log::warning('Failed to delete content image files: '.$e->getMessage());
        }
    }

    private function optimizer(string $context): ImageOptimizationService
    {
        return new ImageOptimizationService(self::PROFILES[$context] ?? 'default');
    }

    /**
     * @return array<string, mixed>
     */
    private function attributesFrom(OptimizedImage $optimized): array
    {
        return [
            'image_disk' => $optimized->disk,
            'image_path' => $optimized->path,
            'thumbnail_path' => $optimized->thumbnailPath,
            'image_width' => $optimized->width,
            'image_height' => $optimized->height,
            'image_file_size' => $optimized->fileSize,
        ];
    }

    private function imagePath(Model $model): ?string
    {
        $path = $model->getAttribute('image_path');

        return is_string($path) && $path !== '' ? $path : null;
    }
}
