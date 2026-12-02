<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Lesson extends Model
{
    use HasFactory;

    protected $fillable = [
        'module_id',
        'title',
        'slug',
        'video_url',
        'description',
        'duration_minutes',
        'is_free_preview',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'is_free_preview' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'module_id');
    }

    public function embedUrl(): ?string
    {
        if (blank($this->video_url)) {
            return null;
        }

        if (str_contains($this->video_url, 'youtu.be/')) {
            $videoId = str($this->video_url)->afterLast('youtu.be/')->before('?')->toString();

            return "https://www.youtube.com/embed/{$videoId}";
        }

        if (preg_match('/(?:youtube\.com\/watch\?v=|youtube\.com\/embed\/)([\w-]+)/', $this->video_url, $matches) === 1) {
            return "https://www.youtube.com/embed/{$matches[1]}";
        }

        return $this->video_url;
    }

    // Relación: Usuarios que han completado esta lección
    public function studentsCompleted(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'lesson_user')
            ->withPivot(['completed', 'completed_at']);
    }

    // Relación Polimórfica: Una lección puede tener comentarios (dudas)
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }
}
