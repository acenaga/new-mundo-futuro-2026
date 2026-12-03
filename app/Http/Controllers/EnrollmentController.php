<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->isPublished(), 404);

        if ($course->is_premium) {
            return redirect()->route('cursos.show', $course)->with(
                'error',
                'Premium — próximamente. Por ahora podés ver las lecciones gratuitas.'
            );
        }

        $request->user()->enrolledCourses()->syncWithoutDetaching([
            $course->getKey() => ['enrolled_at' => now()],
        ]);

        return redirect()->route('cursos.show', $course)->with(
            'status',
            '¡Ya estás inscripto! Empezá por la primera lección.'
        );
    }
}
