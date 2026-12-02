<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $enrolledCourses = $user
            ->enrolledCourses()
            ->with('teacher')
            ->orderByDesc('course_user.enrolled_at')
            ->get();

        $enrolledCourses->each(
            fn ($course) => $course->setAttribute('progress_percent', $course->progressPercentFor($user))
        );

        return view('dashboard', [
            'enrolledCourses' => $enrolledCourses,
        ]);
    }
}
