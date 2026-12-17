<?php

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Post;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

beforeEach(function () {
    Storage::fake('public');
});

test('it deletes orphaned post attachments not referenced in body', function () {
    $post = Post::factory()->create(['body' => '<p>Contenido sin imagen.</p>']);

    $orphan = $post->addMedia(UploadedFile::fake()->image('foto.jpg'))
        ->toMediaCollection('post-body-attachments');

    $this->artisan('media:cleanup-orphans')
        ->expectsOutputToContain('1 adjuntos huérfanos eliminados')
        ->assertExitCode(0);

    expect(Media::find($orphan->id))->toBeNull();
});

test('it deletes orphaned course attachments not referenced in description', function () {
    $course = Course::factory()->create(['description' => '<p>Contenido sin imagen.</p>']);

    $orphan = $course->addMedia(UploadedFile::fake()->image('foto.jpg'))
        ->toMediaCollection('course-description-attachments');

    $this->artisan('media:cleanup-orphans')
        ->expectsOutputToContain('1 adjuntos huérfanos eliminados')
        ->assertExitCode(0);

    expect(Media::find($orphan->id))->toBeNull();
});

test('it preserves attachments referenced in rich content via data-id', function () {
    $post = Post::factory()->create();

    $media = $post->addMedia(UploadedFile::fake()->image('foto.jpg'))
        ->toMediaCollection('post-body-attachments');

    $post->update(['body' => '<p><img data-id="'.$media->uuid.'" src="/some-image.jpg"></p>']);

    $this->artisan('media:cleanup-orphans')
        ->expectsOutputToContain('0 adjuntos huérfanos eliminados')
        ->assertExitCode(0);

    expect(Media::find($media->id))->not->toBeNull();
});

test('it preserves attachments referenced in rich content via storage path', function () {
    $post = Post::factory()->create();

    $media = $post->addMedia(UploadedFile::fake()->image('foto.jpg'))
        ->toMediaCollection('post-body-attachments');

    $post->update(['body' => '<p><img src="/storage/'.$media->id.'/foto.jpg"></p>']);

    $this->artisan('media:cleanup-orphans')
        ->expectsOutputToContain('0 adjuntos huérfanos eliminados')
        ->assertExitCode(0);

    expect(Media::find($media->id))->not->toBeNull();
});

test('it does not preserve attachments if filename only appears as generic text', function () {
    $post = Post::factory()->create();

    $media = $post->addMedia(UploadedFile::fake()->image('foto.jpg'))
        ->toMediaCollection('post-body-attachments');

    // Content contains the filename 'foto.jpg' but no UUID or storage path
    $post->update(['body' => '<p>Para subir tu avatar, elige un archivo como foto.jpg en tu computadora.</p>']);

    $this->artisan('media:cleanup-orphans')
        ->expectsOutputToContain('1 adjuntos huérfanos eliminados')
        ->assertExitCode(0);

    expect(Media::find($media->id))->toBeNull();
});

test('dry run reports orphans without deleting them', function () {
    $post = Post::factory()->create(['body' => '<p>Sin imagen.</p>']);

    $orphan = $post->addMedia(UploadedFile::fake()->image('foto.jpg'))
        ->toMediaCollection('post-body-attachments');

    $this->artisan('media:cleanup-orphans', ['--dry-run' => true])
        ->expectsOutputToContain('1 adjuntos huérfanos encontrados')
        ->assertExitCode(0);

    expect(Media::find($orphan->id))->not->toBeNull();
});

test('it reports zero when no orphans exist', function () {
    $this->artisan('media:cleanup-orphans')
        ->expectsOutput('0 adjuntos huérfanos eliminados.')
        ->assertExitCode(0);
});

test('it deletes imported and generated images older than a week that no content references', function () {
    $disk = Storage::disk('public');
    foreach (['post-images/orphan.webp', 'post-images/in-body.webp', 'covers/orphan.webp', 'covers/cover.webp', 'post-images/in-lesson.webp', 'post-images/in-course.webp'] as $path) {
        $disk->put($path, 'image');
    }
    Post::factory()->create(['body' => '<p><img src="/storage/post-images/in-body.webp" alt=""></p>', 'cover_image_path' => 'covers/cover.webp']);
    Lesson::factory()->create(['description' => '<p><img src="/storage/post-images/in-lesson.webp" alt=""></p>']);
    Course::factory()->create(['description' => '<p><img src="/storage/post-images/in-course.webp" alt=""></p>']);
    $this->travel(8)->days();

    $this->artisan('media:cleanup-orphans')
        ->expectsOutputToContain('2 imágenes importadas o generadas huérfanas eliminadas')
        ->assertExitCode(0);

    expect($disk->exists('post-images/orphan.webp'))->toBeFalse()
        ->and($disk->exists('covers/orphan.webp'))->toBeFalse()
        ->and($disk->exists('post-images/in-body.webp'))->toBeTrue()
        ->and($disk->exists('covers/cover.webp'))->toBeTrue()
        ->and($disk->exists('post-images/in-lesson.webp'))->toBeTrue()
        ->and($disk->exists('post-images/in-course.webp'))->toBeTrue();
});

test('it keeps unreferenced imported images younger than a week because a draft may still use them', function () {
    Storage::disk('public')->put('post-images/fresh.webp', 'image');
    $this->travel(6)->days();

    $this->artisan('media:cleanup-orphans')
        ->expectsOutputToContain('0 imágenes importadas o generadas huérfanas eliminadas')
        ->assertExitCode(0);

    expect(Storage::disk('public')->exists('post-images/fresh.webp'))->toBeTrue();
});

test('dry run reports orphaned imported images without deleting them', function () {
    Storage::disk('public')->put('covers/orphan.webp', 'image');
    $this->travel(8)->days();

    $this->artisan('media:cleanup-orphans', ['--dry-run' => true])
        ->expectsOutputToContain('1 imágenes importadas o generadas huérfanas encontradas')
        ->assertExitCode(0);

    expect(Storage::disk('public')->exists('covers/orphan.webp'))->toBeTrue();
});
