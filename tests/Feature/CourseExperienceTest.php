<?php

use App\Enums\CourseLevel;
use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Lesson;
use App\Models\User;

function courseWithLessons(array $courseAttributes = []): Course
{
    $course = Course::factory()->published()->create($courseAttributes);

    $module = CourseModule::factory()->create([
        'course_id' => $course->id,
        'title' => 'Fundamentos',
        'sort_order' => 0,
    ]);

    Lesson::factory()->create([
        'module_id' => $module->id,
        'title' => 'Introducción gratis',
        'slug' => 'introduccion-gratis-'.$course->id,
        'is_free_preview' => true,
        'duration_minutes' => 10,
        'sort_order' => 0,
    ]);

    Lesson::factory()->create([
        'module_id' => $module->id,
        'title' => 'Lección completa',
        'slug' => 'leccion-completa-'.$course->id,
        'is_free_preview' => false,
        'duration_minutes' => 20,
        'sort_order' => 1,
    ]);

    return $course->fresh();
}

test('the public course catalog only lists published courses', function () {
    $published = courseWithLessons(['title' => 'Curso Visible']);
    Course::factory()->create(['title' => 'Curso Borrador', 'status' => CourseStatus::Draft]);

    $this->get(route('cursos'))
        ->assertSuccessful()
        ->assertSee('Curso Visible')
        ->assertDontSee('Curso Borrador');
});

test('the course catalog filters by level', function () {
    courseWithLessons(['title' => 'Curso Inicial', 'level' => CourseLevel::Beginner]);
    courseWithLessons(['title' => 'Curso Avanzado', 'level' => CourseLevel::Advanced]);

    $this->get(route('cursos', ['nivel' => 'advanced']))
        ->assertSuccessful()
        ->assertSee('Curso Avanzado')
        ->assertDontSee('Curso Inicial');
});

test('draft courses are not accessible through the public detail page', function () {
    $draft = Course::factory()->create(['status' => CourseStatus::Draft]);

    $this->get(route('cursos.show', $draft))->assertNotFound();
});

test('the course detail shows the syllabus and progress call to action', function () {
    $course = courseWithLessons(['title' => 'Curso con Temario']);

    $this->get(route('cursos.show', $course))
        ->assertSuccessful()
        ->assertSee('Curso con Temario')
        ->assertSee('Fundamentos')
        ->assertSee('Introducción gratis')
        ->assertSee('Preview gratis')
        ->assertSee('Iniciar sesión');
});

test('guests can open free preview lessons but are sent to login for locked lessons', function () {
    $course = courseWithLessons();
    $free = $course->lessons()->where('is_free_preview', true)->firstOrFail();
    $locked = $course->lessons()->where('is_free_preview', false)->firstOrFail();

    $this->get(route('cursos.lecciones.show', [$course, $free]))
        ->assertSuccessful()
        ->assertSee('Introducción gratis');

    $this->get(route('cursos.lecciones.show', [$course, $locked]))
        ->assertRedirect(route('login'));
});

test('authenticated users without enrollment cannot open locked lessons', function () {
    $course = courseWithLessons();
    $locked = $course->lessons()->where('is_free_preview', false)->firstOrFail();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('cursos.lecciones.show', [$course, $locked]))
        ->assertRedirect(route('cursos.show', $course))
        ->assertSessionHas('error');
});

test('enrollment is explicit and idempotent', function () {
    $course = courseWithLessons();
    $locked = $course->lessons()->where('is_free_preview', false)->firstOrFail();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('cursos.inscribirse', $course))
        ->assertRedirect(route('cursos.show', $course));

    $this->actingAs($user)
        ->post(route('cursos.inscribirse', $course))
        ->assertRedirect(route('cursos.show', $course));

    expect($course->students()->whereKey($user->id)->count())->toBe(1)
        ->and($user->enrolledCourses()->whereKey($course->id)->exists())->toBeTrue();

    $this->actingAs($user)
        ->get(route('cursos.lecciones.show', [$course, $locked]))
        ->assertSuccessful();
});

test('premium courses cannot be enrolled and only expose free previews', function () {
    $course = courseWithLessons(['is_premium' => true]);
    $free = $course->lessons()->where('is_free_preview', true)->firstOrFail();
    $locked = $course->lessons()->where('is_free_preview', false)->firstOrFail();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('cursos.inscribirse', $course))
        ->assertRedirect(route('cursos.show', $course))
        ->assertSessionHas('error');

    expect($user->enrolledCourses()->whereKey($course->id)->exists())->toBeFalse();

    $this->actingAs($user)
        ->get(route('cursos.lecciones.show', [$course, $locked]))
        ->assertRedirect(route('cursos.show', $course))
        ->assertSessionHas('error');

    $this->actingAs($user)
        ->get(route('cursos.lecciones.show', [$course, $free]))
        ->assertSuccessful();
});

test('lesson completion toggles and updates course progress', function () {
    $course = courseWithLessons();
    $user = User::factory()->create();
    $user->enrolledCourses()->attach($course);

    $firstLesson = $course->lessons()->where('is_free_preview', true)->firstOrFail();
    $secondLesson = $course->lessons()->where('is_free_preview', false)->firstOrFail();

    $this->actingAs($user)
        ->post(route('cursos.lecciones.completar', [$course, $firstLesson]))
        ->assertRedirect();

    expect($course->progressPercentFor($user))->toBe(50)
        ->and($user->completedLessons()->whereKey($firstLesson->id)->wherePivot('completed', true)->exists())->toBeTrue();

    $this->actingAs($user)
        ->post(route('cursos.lecciones.completar', [$course, $secondLesson]))
        ->assertRedirect();

    expect($course->fresh()->progressPercentFor($user))->toBe(100);

    $this->actingAs($user)
        ->post(route('cursos.lecciones.completar', [$course, $firstLesson]))
        ->assertRedirect();

    expect($course->fresh()->progressPercentFor($user))->toBe(50)
        ->and($user->completedLessons()->whereKey($firstLesson->id)->wherePivot('completed', true)->exists())->toBeFalse();
});

test('a lesson cannot be opened through another course', function () {
    $course = courseWithLessons();
    $otherCourse = courseWithLessons(['title' => 'Otro Curso']);
    $lesson = $course->lessons()->where('is_free_preview', true)->firstOrFail();

    $this->get(route('cursos.lecciones.show', [$otherCourse, $lesson]))
        ->assertNotFound();
});

test('the dashboard lists enrolled courses with their progress', function () {
    $course = courseWithLessons(['title' => 'Curso del Dashboard']);
    $user = User::factory()->create();
    $user->enrolledCourses()->attach($course);

    $firstLesson = $course->lessons()->where('is_free_preview', true)->firstOrFail();
    $user->completedLessons()->attach($firstLesson, ['completed' => true, 'completed_at' => now()]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee('Curso del Dashboard')
        ->assertSee('50%');
});

test('the sitemap includes published courses but not drafts', function () {
    $published = courseWithLessons(['title' => 'Curso Publicado']);
    $draft = Course::factory()->create(['title' => 'Curso Oculto', 'status' => CourseStatus::Draft]);

    $this->get(route('sitemap'))
        ->assertSuccessful()
        ->assertSee(route('cursos.show', $published))
        ->assertDontSee(route('cursos.show', $draft));
});
