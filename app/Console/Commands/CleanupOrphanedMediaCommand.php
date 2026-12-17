<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Signature('media:cleanup-orphans {--dry-run : Listar huérfanos sin eliminar}')]
#[Description('Elimina adjuntos del rich editor e imágenes importadas o generadas que ya no están referenciados en el contenido')]
class CleanupOrphanedMediaCommand extends Command
{
    /** @var array<string, string> */
    private const COLLECTION_FIELD_MAP = [
        'post-body-attachments' => 'body',
        'course-description-attachments' => 'description',
    ];

    /**
     * Public-disk folders written by URL imports and AI covers before the editor saves.
     *
     * @var list<string>
     */
    private const GENERATED_IMAGE_DIRECTORIES = ['post-images', 'covers'];

    /**
     * Columns that can reference a stored image by path or URL.
     *
     * @var array<string, list<string>>
     */
    private const IMAGE_REFERENCE_COLUMNS = [
        'posts' => ['body', 'excerpt', 'cover_image_path'],
        'courses' => ['description', 'image_path'],
        'lessons' => ['description'],
    ];

    /**
     * Days an unreferenced image is kept, so a draft left open in the editor can still use it.
     */
    private const GENERATED_IMAGE_GRACE_DAYS = 7;

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $count = 0;

        $media = Media::query()
            ->whereIn('collection_name', array_keys(self::COLLECTION_FIELD_MAP))
            ->with('model')
            ->get();

        foreach ($media as $item) {
            $model = $item->model;

            if (! $model) {
                $this->line("Huérfano (Modelo no existe): [{$item->model_type}#{$item->model_id}] {$item->file_name} ({$item->uuid})");
                $count++;

                if (! $dryRun) {
                    $item->delete();
                }

                continue;
            }

            $field = self::COLLECTION_FIELD_MAP[$item->collection_name];
            $content = (string) ($model->$field ?? '');

            $hasUuid = str_contains($content, $item->uuid);
            $hasStoragePath = str_contains($content, "/storage/{$item->id}/");

            if ($hasUuid || $hasStoragePath) {
                continue;
            }

            $this->line("Huérfano: [{$item->model_type}#{$item->model_id}] {$item->file_name} ({$item->uuid})");
            $count++;

            if (! $dryRun) {
                $item->delete();
            }
        }

        $verb = $dryRun ? 'encontrados' : 'eliminados';
        $this->info("{$count} adjuntos huérfanos {$verb}.");

        $imageCount = $this->cleanupGeneratedImages($dryRun);
        $imageVerb = $dryRun ? 'encontradas' : 'eliminadas';
        $this->info("{$imageCount} imágenes importadas o generadas huérfanas {$imageVerb}.");

        return self::SUCCESS;
    }

    /**
     * Delete imported source images and AI covers that no content references any more.
     */
    private function cleanupGeneratedImages(bool $dryRun): int
    {
        $disk = Storage::disk('public');
        $cutoff = now()->subDays(self::GENERATED_IMAGE_GRACE_DAYS)->getTimestamp();
        $count = 0;

        foreach (self::GENERATED_IMAGE_DIRECTORIES as $directory) {
            foreach ($disk->files($directory) as $path) {
                if ($disk->lastModified($path) > $cutoff || $this->isImageReferenced($path)) {
                    continue;
                }

                $this->line("Imagen huérfana: {$path}");
                $count++;

                if (! $dryRun) {
                    $disk->delete($path);
                }
            }
        }

        return $count;
    }

    private function isImageReferenced(string $path): bool
    {
        // Unescaped wildcards only widen the match, which errs on the side of keeping the file.
        $pattern = '%'.$path.'%';

        foreach (self::IMAGE_REFERENCE_COLUMNS as $table => $columns) {
            $isReferenced = DB::table($table)
                ->where(function ($query) use ($columns, $pattern): void {
                    foreach ($columns as $column) {
                        $query->orWhere($column, 'like', $pattern);
                    }
                })
                ->exists();

            if ($isReferenced) {
                return true;
            }
        }

        return false;
    }
}
