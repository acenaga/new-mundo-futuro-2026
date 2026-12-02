<?php

namespace Database\Seeders;

use App\Enums\CourseLevel;
use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = User::first() ?? User::factory()->create(['name' => 'Alex Vanguard', 'email' => 'alex@mundofuturo.com']);

        $courses = [
            [
                'title' => 'Mastering Next.js 14 & Edge Computing',
                'description' => 'Optimización extrema, Server Components y despliegue global en el borde. Aprende a construir aplicaciones web de alto rendimiento con las últimas características de Next.js.',
                'level' => CourseLevel::Advanced,
                'is_featured' => true,
            ],
            [
                'title' => 'Three.js: La Web Visual',
                'description' => 'Crea experiencias 3D impresionantes en el navegador. Desde la geometría básica hasta shaders avanzados y animaciones fluidas.',
                'level' => CourseLevel::Intermediate,
                'is_featured' => true,
            ],
            [
                'title' => 'Ética Hacker para la Web',
                'description' => 'Aprende a identificar cuellos de botella y fugas de memoria usando Chrome DevTools. Seguridad ofensiva aplicada al desarrollo web.',
                'level' => CourseLevel::Advanced,
                'is_featured' => false,
            ],
            [
                'title' => 'IA Generativa en el Frontend',
                'description' => 'Integra modelos de lenguaje y generación de imágenes en tus aplicaciones web. Construye interfaces inteligentes con APIs de OpenAI y Anthropic.',
                'level' => CourseLevel::Intermediate,
                'is_featured' => false,
            ],
            [
                'title' => 'Rust para Desarrolladores Web',
                'description' => 'Domina el lenguaje más amado por los desarrolladores. Construye herramientas de línea de comandos, servidores web ultrarrápidos y módulos WebAssembly.',
                'level' => CourseLevel::Advanced,
                'is_featured' => false,
            ],
            [
                'title' => 'Micro-Frontends con Module Federation',
                'description' => 'Arquitecturas escalables para equipos grandes. Aprende a dividir tu frontend en módulos independientes que se despliegan por separado.',
                'level' => CourseLevel::Advanced,
                'is_featured' => false,
            ],
        ];

        $curriculum = [
            [
                'title' => 'Fundamentos',
                'lessons' => [
                    ['title' => 'Introducción', 'duration_minutes' => 12, 'is_free_preview' => true],
                    ['title' => 'Conceptos clave', 'duration_minutes' => 18, 'is_free_preview' => false],
                ],
            ],
            [
                'title' => 'Práctica',
                'lessons' => [
                    ['title' => 'Manos a la obra', 'duration_minutes' => 25, 'is_free_preview' => false],
                    ['title' => 'Proyecto final', 'duration_minutes' => 30, 'is_free_preview' => false],
                ],
            ],
        ];

        foreach ($courses as $data) {
            $slug = Str::slug($data['title']);

            $course = Course::updateOrCreate(
                ['slug' => $slug],
                [
                    'user_id' => $teacher->id,
                    'title' => $data['title'],
                    'slug' => $slug,
                    'description' => $data['description'],
                    'image_path' => null,
                    'status' => CourseStatus::Published,
                    'level' => $data['level'],
                    'is_premium' => false,
                    'is_featured' => $data['is_featured'],
                ]
            );

            foreach ($curriculum as $moduleIndex => $moduleData) {
                $module = CourseModule::firstOrCreate(
                    ['course_id' => $course->id, 'title' => $moduleData['title']],
                    ['sort_order' => $moduleIndex]
                );

                foreach ($moduleData['lessons'] as $lessonIndex => $lessonData) {
                    Lesson::firstOrCreate(
                        ['slug' => Str::slug($course->slug.'-'.$moduleData['title'].'-'.$lessonData['title'])],
                        [
                            'module_id' => $module->id,
                            'title' => $lessonData['title'],
                            'video_url' => null,
                            'description' => null,
                            'duration_minutes' => $lessonData['duration_minutes'],
                            'is_free_preview' => $lessonData['is_free_preview'],
                            'sort_order' => $lessonIndex,
                        ]
                    );
                }
            }
        }
    }
}
