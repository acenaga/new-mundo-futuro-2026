<?php

namespace App\Http\Controllers;

use App\Enums\CourseLevel;
use App\Models\Course;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $level = $request->string('nivel')->toString();

        $query = Course::published()
            ->with(['teacher', 'lessons'])
            ->orderByDesc('is_featured')
            ->latest();

        if (in_array($level, array_column(CourseLevel::cases(), 'value'), true)) {
            $query->where('level', $level);
        }

        return view('cursos.index', [
            'courses' => $query->paginate(9)->withQueryString(),
            'levels' => CourseLevel::cases(),
            'selectedLevel' => $level,
        ]);
    }

    public function show(Request $request, Course $course): View
    {
        abort_unless($course->isPublished(), 404);

        $course->load(['teacher', 'modules.lessons']);

        $user = $request->user();
        $isEnrolled = $user !== null && $course->isEnrolledBy($user);
        $completedLessonIds = $user === null
            ? []
            : $user->completedLessons()->wherePivot('completed', true)->pluck('lessons.id')->all();

        $lessons = $course->modules->flatMap->lessons;
        $firstLesson = $lessons->first();
        $nextLesson = $lessons->first(
            fn ($lesson): bool => ! in_array($lesson->getKey(), $completedLessonIds, true)
        );

        return view('cursos.show', [
            'course' => $course,
            'isEnrolled' => $isEnrolled,
            'completedLessonIds' => $completedLessonIds,
            'progress' => $course->progressPercentFor($user),
            'nextLesson' => $nextLesson ?? $firstLesson,
            'firstLesson' => $firstLesson,
        ]);
    }
}
