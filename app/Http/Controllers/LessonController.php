<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LessonController extends Controller
{
    public function show(Request $request, Course $course, Lesson $lesson): View|RedirectResponse
    {
        abort_unless($course->isPublished(), 404);

        $lesson->loadMissing('module');
        abort_unless($lesson->module?->course_id === $course->getKey(), 404);

        $user = $request->user();

        if (! $lesson->is_free_preview) {
            if ($user === null) {
                return redirect()->guest(route('login'));
            }

            if (! $course->hasLessonAccess($user, $lesson)) {
                $message = $course->is_premium
                    ? 'Este curso es Premium — próximamente. Por ahora podés ver las lecciones gratuitas.'
                    : 'Inscribite al curso para acceder a esta lección.';

                return redirect()->route('cursos.show', $course)->with('error', $message);
            }
        }

        $lessons = $course->lessons()->get();
        $index = $lessons->search(fn (Lesson $item): bool => $item->getKey() === $lesson->getKey());

        $isCompleted = $user !== null && $user->completedLessons()
            ->whereKey($lesson->getKey())
            ->wherePivot('completed', true)
            ->exists();

        return view('cursos.leccion', [
            'course' => $course,
            'lesson' => $lesson,
            'isEnrolled' => $user !== null && $course->isEnrolledBy($user),
            'isCompleted' => $isCompleted,
            'previousLesson' => is_int($index) && $index > 0 ? $lessons[$index - 1] : null,
            'nextLesson' => is_int($index) && $index < $lessons->count() - 1 ? $lessons[$index + 1] : null,
        ]);
    }

    public function complete(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        abort_unless($course->isPublished(), 404);

        $lesson->loadMissing('module');
        abort_unless($lesson->module?->course_id === $course->getKey(), 404);

        $user = $request->user();
        abort_unless($course->isEnrolledBy($user), 403);

        $isCompleted = $user->completedLessons()
            ->whereKey($lesson->getKey())
            ->wherePivot('completed', true)
            ->exists();

        $user->completedLessons()->syncWithoutDetaching([
            $lesson->getKey() => [
                'completed' => ! $isCompleted,
                'completed_at' => $isCompleted ? null : now(),
            ],
        ]);

        return back()->with('status', $isCompleted
            ? 'Lección marcada como pendiente.'
            : '¡Lección completada!');
    }
}
