@props(['course', 'completedLessonIds' => [], 'isEnrolled' => false])

@php
    $user = auth()->user();
@endphp

<div class="space-y-4">
    @forelse ($course->modules as $module)
        <section class="overflow-hidden rounded-2xl border" :class="isDark ? 'border-[#3a3a55] bg-[#1b1b25]' : 'border-gray-200 bg-white'">
            <header class="flex items-center justify-between gap-3 border-b px-5 py-4" :class="isDark ? 'border-[#3a3a55]' : 'border-gray-200'">
                <h3 class="font-display text-lg font-bold" :class="isDark ? 'text-[#e2e2f0]' : 'text-[#12121d]'">{{ $module->title }}</h3>
                <span class="text-xs" :class="isDark ? 'text-[#9999b3]' : 'text-gray-500'">{{ $module->lessons->count() }} lecciones</span>
            </header>

            <ul class="divide-y" :class="isDark ? 'divide-[#3a3a55]' : 'divide-gray-100'">
                @foreach ($module->lessons as $lesson)
                    @php
                        $completed = in_array($lesson->getKey(), $completedLessonIds, true);
                        $accessible = $lesson->is_free_preview || ($user !== null && $course->hasLessonAccess($user, $lesson));
                    @endphp
                    <li>
                        @if ($accessible)
                            <a href="{{ route('cursos.lecciones.show', [$course, $lesson]) }}"
                                class="flex items-center gap-3 px-5 py-4 transition-colors"
                                :class="isDark ? 'hover:bg-[#21212d]' : 'hover:bg-[#f4f4fb]'">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-bold"
                                    :class="isDark ? 'bg-[#292934] text-[#c1c1ff]' : 'bg-[#e8e8ff] text-[#110090]'">
                                    {{ $loop->iteration }}
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-medium" :class="isDark ? 'text-[#e2e2f0]' : 'text-[#12121d]'">{{ $lesson->title }}</span>
                                    <span class="mt-0.5 flex flex-wrap items-center gap-2 text-xs" :class="isDark ? 'text-[#9999b3]' : 'text-gray-500'">
                                        <span>{{ $lesson->duration_minutes }} min</span>
                                        @if ($lesson->is_free_preview)
                                            <span class="font-semibold text-emerald-700 dark:text-emerald-300">Preview gratis</span>
                                        @endif
                                        @if ($completed)
                                            <span class="font-semibold text-[#110090] dark:text-[#c1c1ff]">Completada</span>
                                        @endif
                                    </span>
                                </span>
                                <span class="text-lg" :class="isDark ? 'text-[#9999b3]' : 'text-gray-400'" aria-hidden="true">→</span>
                            </a>
                        @else
                            <div class="flex items-center gap-3 px-5 py-4">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-bold"
                                    :class="isDark ? 'bg-[#292934] text-[#9999b3]' : 'bg-gray-100 text-gray-500'">
                                    {{ $loop->iteration }}
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-medium" :class="isDark ? 'text-[#b8b8ca]' : 'text-[#4a4a6a]'">{{ $lesson->title }}</span>
                                    <span class="mt-0.5 block text-xs" :class="isDark ? 'text-[#9999b3]' : 'text-gray-500'">
                                        {{ $course->is_premium ? 'Disponible con Premium — próximamente' : ($isEnrolled ? 'Lección bloqueada' : 'Inscribite para acceder') }}
                                    </span>
                                </span>
                                <svg class="h-4 w-4 shrink-0" :class="isDark ? 'text-[#9999b3]' : 'text-gray-400'" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75M6 10.5h12a1.5 1.5 0 0 1 1.5 1.5v7.5A1.5 1.5 0 0 1 18 21H6a1.5 1.5 0 0 1-1.5-1.5v-7.5A1.5 1.5 0 0 1 6 10.5Z" />
                                </svg>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p class="text-sm" :class="isDark ? 'text-[#9999b3]' : 'text-gray-500'">El temario estará disponible en breve.</p>
    @endforelse
</div>
