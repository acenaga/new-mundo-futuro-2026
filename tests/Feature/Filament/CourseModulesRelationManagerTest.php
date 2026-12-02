<?php

use App\Enums\CourseStatus;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\RelationManagers\ModulesRelationManager;
use App\Models\Course;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('editor', 'web');
    Role::findOrCreate('tutor', 'web');
});

test('an admin can create a module with lessons from the course relation manager', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $course = Course::factory()->create(['status' => CourseStatus::Draft]);

    $this->actingAs($admin);

    Livewire::test(ModulesRelationManager::class, [
        'ownerRecord' => $course,
        'pageClass' => EditCourse::class,
    ])
        ->callAction(TestAction::make('create')->table(), data: [
            'title' => 'Módulo de Prueba',
            'sort_order' => 1,
            'lessons' => [
                [
                    'title' => 'Lección de Prueba',
                    'slug' => 'leccion-de-prueba',
                    'duration_minutes' => 15,
                    'is_free_preview' => true,
                    'sort_order' => 1,
                ],
            ],
        ])
        ->assertHasNoFormErrors();

    $module = $course->modules()->where('title', 'Módulo de Prueba')->firstOrFail();

    expect($module->lessons)->toHaveCount(1)
        ->and($module->lessons->first()->slug)->toBe('leccion-de-prueba')
        ->and($module->lessons->first()->is_free_preview)->toBeTrue();
});
