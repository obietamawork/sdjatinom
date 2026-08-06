<?php

namespace App\Console\Commands;

use App\Models\GalleryPhoto;
use App\Services\Media\ImageOptimizationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

class MediaRegenerateGalleryVariants extends Command
{
    protected $signature = 'media:regenerate-gallery-variants
        {--photo= : Only process a specific photo ID}
        {--dry-run : List what would be processed without making changes}';

    protected $description = 'Regenerate all media variants for gallery photos';

    /**
     * Execute the console command.
     */
    public function handle(ImageOptimizationService $service): int
    {
        $query = GalleryPhoto::query();

        if ($photoId = $this->option('photo')) {
            $query->where('id', $photoId);
        }

        $photos = $query->get();

        if ($photos->isEmpty()) {
            $this->warn('No gallery photos found.');

            return Command::SUCCESS;
        }

        $this->info(sprintf('Processing %d photo(s)...', $photos->count()));

        $success = 0;
        $skipped = 0;
        $failed = 0;
        $disk = config('media.disk');

        foreach ($photos as $photo) {
            $this->line(sprintf('  [%d] %s', $photo->id, $photo->alt_text ?: '(no alt text)'));

            if (! $photo->path || ! Storage::disk($disk)->exists($photo->path)) {
                $this->warn('    ↳ Source file missing, skipping.');
                $skipped++;

                continue;
            }

            if ($this->option('dry-run')) {
                $this->line('    ↳ Would regenerate variants (dry-run).');
                $skipped++;

                continue;
            }

            try {
                $filename = basename($photo->path);
                $subdirectory = dirname($photo->path);
                // Extract subdirectory relative to base
                $baseDir = config('media.base_directory');
                $relativeSub = str_replace($baseDir.'/', '', $subdirectory);

                $service->generateVariants($photo->path, $filename, $relativeSub);
                $this->info('    ✓ Variants generated.');
                $success++;
            } catch (Throwable $e) {
                $this->error('    ✗ Failed: '.$e->getMessage());
                $failed++;
            }
        }

        $this->newLine();
        $this->table(
            ['Status', 'Count'],
            [
                ['Success', $success],
                ['Skipped', $skipped],
                ['Failed', $failed],
                ['Total', $photos->count()],
            ]
        );

        if ($failed > 0) {
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
