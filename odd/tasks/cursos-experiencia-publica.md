# Cursos — experiencia pública (MVP)

Objetivo: habilitar catálogo, detalle, lecciones con preview, inscripción y progreso para cursos publicados. Sin billing real ni gamificación. Branch: `develop`. Delivery: work units on branch. Test runner: `php artisan test --compact`.

## Specs

- **S1 — Catálogo público**: `GET /cursos` lista únicamente cursos `published`, ordenados por `is_featured` y luego por novedad. Muestra título, descripción corta, nivel y duración derivada (suma de `duration_minutes` de sus lecciones). Los borradores/archivados no aparecen.
- **S2 — Detalle**: `GET /cursos/{course:slug}` funciona solo para cursos publicados (404 para draft/archived). Muestra portada, descripción, profesor, syllabus (módulos y lecciones con estado preview/bloqueado), progreso si el usuario está inscripto y CTA de inscripción/continuar.
- **S3 — Lección y acceso**: `GET /cursos/{course:slug}/lecciones/{lesson:slug}` muestra el reproductor. Una lección con `is_free_preview = true` es visible para invitados. Una lección sin preview exige usuario autenticado y verificado **e** inscripción al curso. Si no cumple, redirige a login (invitado) o al detalle del curso con aviso (autenticado no inscripto). Una lección debe pertenecer al curso de la URL, si no 404.
- **S4 — Inscripción explícita**: `POST /cursos/{course:slug}/inscribirse` (auth + verified) crea o reutiliza la fila en `course_user` de forma idempotente y redirige al detalle. Un curso `is_premium` no se puede inscribir: redirige al detalle con aviso "Premium — próximamente".
- **S5 — Progreso**: `POST /cursos/{course:slug}/lecciones/{lesson:slug}/completar` (auth + verified + inscripto) alterna la lección como completada en `lesson_user`. El porcentaje del curso = lecciones completadas / total de lecciones (0 si no hay lecciones). Es idempotente.
- **S6 — Premium diferido**: `is_premium = true` muestra badge "Premium" y solo permite ver lecciones `is_free_preview`. No hay cobro ni suscripción en este MVP.
- **S7 — Admin**: desde `CourseResource` se administran módulos y sus lecciones (crear, editar, borrar, ordenar). El formulario de curso incluye `level` y `is_featured`, y elimina del seeder los campos muertos `badge`/`duration_label`.
- **S8 — SEO y navegación**: el navbar habilita "Cursos"; la home enlaza al catálogo y al detalle real; `sitemap.xml` incluye cursos publicados; el detalle emite JSON-LD `Course`.
- **S9 — Tests**: cubrir visibilidad del catálogo, 404 de draft, preview público, gating de lección completa, inscripción idempotente, bloqueo premium, progreso y sitemap.

## Tasks

- **T1 — Esquema y modelos** ✅ (S1, S4, S5, S6): migración `level`/`is_featured` en `courses`, tabla `course_user`, unique en `lessons.slug`; enum `CourseLevel`; relaciones y helpers en `Course`, `User`, `Lesson`; factories `CourseModuleFactory`, `LessonFactory`; actualizar `CourseFactory`/`CourseSeeder`.
- **T2 — Admin Filament** ✅ (S7): `CourseForm` con nivel/destacado, `ModulesRelationManager` con lecciones inline, tabla e infolist; registrar relation manager en `CourseResource`.
- **T3 — Catálogo y navegación** ✅ (S1, S8): `CourseController@index`, vista `cursos/index`, componente `cursos/card`, navbar y links de la home.
- **T4 — Detalle y syllabus** ✅ (S2, S6, S8): `CourseController@show`, vista `cursos/show`, componente `cursos/curriculum`, JSON-LD, gating de acceso.
- **T5 — Lección** ✅ (S3): `LessonController@show`, vista `cursos/leccion`, reglas de preview/auth/inscripción.
- **T6 — Inscripción y progreso** ✅ (S4, S5): `EnrollmentController@store`, `LessonController@complete`, rutas y bloque "Mis cursos" en dashboard.
- **T7 — Sitemap** ✅ (S8): incluir cursos publicados en `SitemapController` y `sitemap.blade.php`.
- **T8 — Tests y formato** ✅ (S9): tests Feature de cursos y ejecutar `vendor/bin/pint --dirty --format agent`.

## Log

- **L1** (usuario): "que me propones para la expriencia publica de los cursos?"
- **L2** (usuario): "confirmo este alcance" — se confirma MVP sin premium real (solo previews) ni gamificación, con inscripción explícita.
- **L3** (decisión): el admin actual no gestiona módulos/lecciones y no hay tests de cursos; T1/T2 van primero. Se usa tabla `course_user` explícita. No se construye paywall sin billing. `lessons.slug` pasa a unique para route binding; el detalle de lección valida pertenencia al curso.
- **L4** (verificación): T1–T8 implementadas. `php artisan test --compact tests/Feature/CourseExperienceTest.php tests/Feature/Filament/CourseModulesRelationManagerTest.php` → 13 passed (58 assertions). Suite completa: 209 passed, 11 fallos preexistentes en `WebArticleExtractorTest` por resolución DNS del entorno (no relacionados con cursos). `vendor/bin/pint --dirty --format agent` sin cambios pendientes. Migraciones y seeder verificados sobre SQLite temporal (6 cursos, 24 lecciones).
- **L5** (commits): T1 `8886870`, T2 `5cf23e1`, T3–T8 `53efb62`.
- **L6** (verificación real, MariaDB 10.11): migraciones propias aplicadas sobre `mundo_futuro` (sin tocar la migración pendiente ajena de agentes). Seeder actualizado a `updateOrCreate` para alinear `level`/`is_featured` en cursos existentes; reseed OK: 6 cursos, 12 módulos, 24 lecciones, 1 h 25 min cada uno. Smoke HTTP con Herd (reiniciado por FPM caído): `/`, `/cursos`, filtro `?nivel=intermediate`, detalle con JSON-LD/syllabus, preview pública 200, lección bloqueada redirige a login (invitado) y a detalle (autenticado sin inscripción), `sitemap.xml` con 6 cursos. E2E con usuario temporal: login → inscripción → lección bloqueada 200 → completar → dashboard 25%; usuario y pivotes eliminados al final. 13 tests siguen pasando; Pint limpio.
