<?php

namespace App\Models;

use App\Enums\CourseLevel;
use App\Enums\CourseStatus;
use App\Filament\RichEditor\Plugins\YouTubeEmbedRichContentPlugin;
use Database\Factories\CourseFactory;
use Filament\Forms\Components\RichEditor\FileAttachmentProviders\SpatieMediaLibraryFileAttachmentProvider;
use Filament\Forms\Components\RichEditor\Models\Concerns\InteractsWithRichContent;
use Filament\Forms\Components\RichEditor\Models\Contracts\HasRichContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Course extends Model implements HasMedia, HasRichContent
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    use InteractsWithMedia;
    use InteractsWithRichContent;

    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'description',
        'image_path',
        'status',
        'level',
        'is_premium',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'status' => CourseStatus::class,
            'level' => CourseLevel::class,
            'is_premium' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function setUpRichContent(): void
    {
        $this->registerRichContent('description')
            ->fileAttachmentsDisk('public')
            ->fileAttachmentsVisibility('public')
            ->fileAttachmentProvider(
                SpatieMediaLibraryFileAttachmentProvider::make()
                    ->collection('course-description-attachments'),
            )
            ->plugins([
                YouTubeEmbedRichContentPlugin::make(),
            ]);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function modules(): HasMany
    {
        return $this->hasMany(CourseModule::class)->orderBy('sort_order');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', CourseStatus::Published);
    }

    public function isPublished(): bool
    {
        return $this->status === CourseStatus::Published;
    }

    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(
            Lesson::class,
            CourseModule::class,
            'course_id',
            'module_id',
            'id',
            'id'
        )
            ->orderBy('course_modules.sort_order')
            ->orderBy('lessons.sort_order');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['enrolled_at', 'completed_at'])
            ->withTimestamps();
    }

    public function isEnrolledBy(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $this->students()->whereKey($user->getKey())->exists();
    }

    public function hasLessonAccess(User $user, Lesson $lesson): bool
    {
        if ($lesson->is_free_preview) {
            return true;
        }

        if ($this->is_premium) {
            return false;
        }

        return $this->isEnrolledBy($user);
    }

    public function durationMinutes(): int
    {
        if ($this->relationLoaded('lessons')) {
            return (int) $this->lessons->sum('duration_minutes');
        }

        return (int) $this->lessons()->sum('duration_minutes');
    }

    public function durationLabel(): string
    {
        $minutes = $this->durationMinutes();

        if ($minutes === 0) {
            return 'Sin lecciones';
        }

        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        return collect([$hours > 0 ? "{$hours} h" : null, $remainingMinutes > 0 ? "{$remainingMinutes} min" : null])
            ->filter()
            ->implode(' ');
    }

    public function progressPercentFor(?User $user): int
    {
        $totalLessons = $this->lessons()->count();

        if ($user === null || $totalLessons === 0) {
            return 0;
        }

        $completedLessons = $user->completedLessons()
            ->whereHas('module', fn ($query) => $query->where('course_id', $this->getKey()))
            ->wherePivot('completed', true)
            ->count();

        return (int) round(($completedLessons / $totalLessons) * 100);
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }
}
