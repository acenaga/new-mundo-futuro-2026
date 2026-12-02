<?php

use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeveloperResourceController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TutorialController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/publicaciones', [PostController::class, 'index'])->name('publicaciones');
Route::get('/publicaciones/{article:slug}', [PostController::class, 'show'])->name('publicaciones.show');
Route::get('/tutoriales', [TutorialController::class, 'index'])->name('tutoriales');
Route::get('/tutoriales/{tutorial:slug}', [TutorialController::class, 'show'])->name('tutoriales.show');
Route::get('/recursos', [DeveloperResourceController::class, 'index'])->name('recursos');
Route::get('/recursos/{developerResource:slug}', [DeveloperResourceController::class, 'show'])->name('recursos.show');
Route::get('/cursos', [CourseController::class, 'index'])->name('cursos');
Route::get('/cursos/{course:slug}', [CourseController::class, 'show'])->name('cursos.show');
Route::get('/cursos/{course:slug}/lecciones/{lesson:slug}', [LessonController::class, 'show'])->name('cursos.lecciones.show');

Route::post('/cursos/{course:slug}/inscribirse', [EnrollmentController::class, 'store'])
    ->middleware(['auth', 'verified'])
    ->name('cursos.inscribirse');
Route::post('/cursos/{course:slug}/lecciones/{lesson:slug}/completar', [LessonController::class, 'complete'])
    ->middleware(['auth', 'verified'])
    ->name('cursos.lecciones.completar');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

Route::get('dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

require __DIR__.'/settings.php';
