@php
    $user = auth()->user();
    $previousAccessible = $previousLesson !== null && ($previousLesson->is_free_preview || ($user !== null && $course->hasLessonAccess($user, $previousLesson)));
    $nextAccessible = $nextLesson !== null && ($nextLesson->is_free_preview || ($user !== null && $course->hasLessonAccess($user, $nextLesson)));
    $embedUrl = $lesson->embedUrl();
@endphp

<x-layouts.public
    :title="$lesson->title . ' — ' . $course->title . ' — ' . config('app.name')"
    :description="Str::limit(strip_tags($course->description), 155)"
    :canonical="route('cursos.lecciones.show', [$course, $lesson])">
    <main class="mx-auto max-w-5xl px-6 py-12 lg:px-8 lg:py-16">
        <a href="{{ route('cursos.show', $course) }}" class="text-sm font-semibold text-[#110090] dark:text-[#c1c1ff]">← Volver al curso</a>

        @if (session('status'))
            <p class="mt-6 rounded-xl border border-emerald-400/40 bg-emerald-400/10 p-4 text-sm text-emerald-800 dark:text-emerald-200">{{ session('status') }}</p>
        @endif

        <p class="mt-8 font-display text-xs font-semibold uppercase tracking-[0.18em] text-[#f4bf27]">{{ $lesson->module->title }}</p>
        <h1 class="font-display mt-2 text-3xl font-bold tracking-tight lg:text-4xl" :class="isDark ? 'text-[#e2e2f0]' : 'text-[#12121d]'">{{ $lesson->title }}</h1>
        <p class="mt-2 text-sm" :class="isDark ? 'text-[#9999b3]' : 'text-[#4a4a6a]'">{{ $lesson->duration_minutes }} min · {{ $course->title }}</p>

        <div class="mt-8 overflow-hidden rounded-2xl border bg-black" :class="isDark ? 'border-[#3a3a55]' : 'border-gray-200'">
            @if ($embedUrl !== null)
                <div class="aspect-video">
                    <iframe src="{{ $embedUrl }}" title="{{ $lesson->title }}" class="h-full w-full"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                </div>
            @else
                <div class="flex aspect-video items-center justify-center p-8 text-center">
                    <div>
                        <p class="font-display text-lg font-bold text-white">Video en preparación</p>
                        <p class="mt-2 text-sm text-gray-400">El contenido de esta lección se publicará en breve.</p>
                    </div>
                </div>
            @endif
        </div>

        @if (filled($lesson->description))
            <div class="prose prose-lg mt-8 max-w-none dark:prose-invert">
                {!! nl2br(e($lesson->description)) !!}
            </div>
        @endif

        <div class="mt-10 flex flex-wrap items-center gap-3">
            @if ($isEnrolled)
                <form method="POST" action="{{ route('cursos.lecciones.completar', [$course, $lesson]) }}">
                    @csrf
                    <button type="submit"
                        class="font-display inline-flex items-center justify-center rounded-xl px-5 py-3 text-sm font-bold transition {{ $isCompleted ? 'border border-[#110090]/20 bg-white text-[#12121d] hover:border-[#110090]/40 dark:border-[#3a3a55] dark:bg-[#21212d] dark:text-[#e2e2f0]' : 'bg-[#f4bf27] text-[#342600] hover:brightness-110' }}">
                        {{ $isCompleted ? 'Marcar como pendiente' : 'Marcar como completada' }}
                    </button>
                </form>
            @else
                <a href="{{ route('cursos.show', $course) }}"
                    class="font-display inline-flex items-center justify-center rounded-xl bg-[#f4bf27] px-5 py-3 text-sm font-bold text-[#342600] transition hover:brightness-110">
                    Inscribite para guardar tu progreso
                </a>
            @endif
        </div>

        <nav class="mt-10 flex items-center justify-between gap-4 border-t pt-6" :class="isDark ? 'border-[#3a3a55]' : 'border-gray-200'" aria-label="Navegación de lecciones">
            <div class="min-w-0">
                @if ($previousLesson)
                    @if ($previousAccessible)
                        <a href="{{ route('cursos.lecciones.show', [$course, $previousLesson]) }}" class="text-sm font-semibold text-[#110090] dark:text-[#c1c1ff]">← {{ Str::limit($previousLesson->title, 40) }}</a>
                    @else
                        <span class="text-sm" :class="isDark ? 'text-[#9999b3]' : 'text-gray-500'">← {{ Str::limit($previousLesson->title, 40) }}</span>
                    @endif
                @endif
            </div>
            <div class="min-w-0 text-right">
                @if ($nextLesson)
                    @if ($nextAccessible)
                        <a href="{{ route('cursos.lecciones.show', [$course, $nextLesson]) }}" class="text-sm font-semibold text-[#110090] dark:text-[#c1c1ff]">{{ Str::limit($nextLesson->title, 40) }} →</a>
                    @else
                        <span class="text-sm" :class="isDark ? 'text-[#9999b3]' : 'text-gray-500'">{{ Str::limit($nextLesson->title, 40) }} →</span>
                    @endif
                @endif
            </div>
        </nav>
    </main>
</x-layouts.public>
