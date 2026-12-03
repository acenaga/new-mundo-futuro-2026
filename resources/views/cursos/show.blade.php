@php
    $user = auth()->user();
    $lessons = $course->modules->flatMap->lessons;
    $firstFreePreview = $lessons->firstWhere('is_free_preview', true);
    $nextAccessible = $nextLesson !== null && ($nextLesson->is_free_preview || ($user !== null && $course->hasLessonAccess($user, $nextLesson)));

    $structuredData = json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'Course',
        'name' => $course->title,
        'description' => strip_tags($course->description),
        'url' => route('cursos.show', $course),
        'inLanguage' => 'es',
        'provider' => [
            '@type' => 'Organization',
            'name' => config('app.name'),
            'url' => route('home'),
        ],
    ] + ($course->is_premium ? [] : [
        'offers' => [
            '@type' => 'Offer',
            'category' => 'Free',
            'price' => 0,
            'priceCurrency' => 'USD',
            'availability' => 'https://schema.org/InStock',
        ],
    ]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
@endphp

<x-layouts.public
    :title="$course->title . ' — Cursos — ' . config('app.name')"
    :description="Str::limit(strip_tags($course->description), 155)"
    :canonical="route('cursos.show', $course)">
    <main class="mx-auto max-w-7xl px-6 py-12 lg:px-8 lg:py-16">
        <a href="{{ route('cursos') }}" class="text-sm font-semibold text-[#110090] dark:text-[#c1c1ff]">← Volver a cursos</a>

        @if (session('status'))
            <p class="mt-6 rounded-xl border border-emerald-400/40 bg-emerald-400/10 p-4 text-sm text-emerald-800 dark:text-emerald-200">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p class="mt-6 rounded-xl border border-amber-400/50 bg-amber-400/10 p-4 text-sm text-amber-800 dark:text-amber-200">{{ session('error') }}</p>
        @endif

        <div class="mt-8 grid gap-8 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
            <article>
                <div class="flex flex-wrap gap-2">
                    <span class="rounded-full bg-[#110090]/10 px-3 py-1.5 text-sm font-semibold text-[#110090] dark:bg-[#c1c1ff]/15 dark:text-[#c1c1ff]">{{ $course->level->label() }}</span>
                    @if ($course->is_featured)
                        <span class="rounded-full bg-[#f4bf27]/20 px-3 py-1.5 text-sm font-semibold text-[#7a5c00] dark:text-[#f4bf27]">Destacado</span>
                    @endif
                    @if ($course->is_premium)
                        <span class="rounded-full bg-[#3b2068]/10 px-3 py-1.5 text-sm font-semibold text-[#5b3d99] dark:bg-[#3b2068] dark:text-[#d3bbff]">Premium — próximamente</span>
                    @endif
                </div>

                <h1 class="font-display mt-4 text-4xl font-bold tracking-tight lg:text-5xl" :class="isDark ? 'text-[#e2e2f0]' : 'text-[#12121d]'">{{ $course->title }}</h1>

                <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm" :class="isDark ? 'text-[#9999b3]' : 'text-[#4a4a6a]'">
                    <span>{{ $lessons->count() }} lecciones</span>
                    <span>{{ $course->durationLabel() }}</span>
                    @if ($course->teacher)
                        <span>por {{ $course->teacher->name }}</span>
                    @endif
                </div>

                <div class="prose prose-lg mt-8 max-w-none dark:prose-invert">
                    {!! $course->description !!}
                </div>

                <section class="mt-12">
                    <h2 class="font-display text-2xl font-bold" :class="isDark ? 'text-[#e2e2f0]' : 'text-[#12121d]'">Temario</h2>
                    <div class="mt-5">
                        <x-cursos.curriculum :course="$course" :completed-lesson-ids="$completedLessonIds" :is-enrolled="$isEnrolled" />
                    </div>
                </section>
            </article>

            <aside class="lg:sticky lg:top-24">
                <div class="rounded-2xl border p-6" :class="isDark ? 'border-[#3a3a55] bg-[#1b1b25]' : 'border-gray-200 bg-white'">
                    @if ($course->is_premium)
                        <p class="font-display text-lg font-bold" :class="isDark ? 'text-[#e2e2f0]' : 'text-[#12121d]'">Premium — próximamente</p>
                        <p class="mt-2 text-sm leading-6" :class="isDark ? 'text-[#9999b3]' : 'text-[#4a4a6a]'">
                            Estamos preparando el acceso Premium. Mientras tanto podés ver las lecciones marcadas como preview gratis.
                        </p>
                        @if ($firstFreePreview)
                            <a href="{{ route('cursos.lecciones.show', [$course, $firstFreePreview]) }}"
                                class="font-display mt-5 inline-flex w-full items-center justify-center rounded-xl bg-[#f4bf27] px-5 py-3 text-sm font-bold text-[#342600] transition hover:brightness-110">
                                Ver preview gratis
                            </a>
                        @endif
                    @elseif ($isEnrolled)
                        <p class="font-display text-lg font-bold" :class="isDark ? 'text-[#e2e2f0]' : 'text-[#12121d]'">Tu progreso</p>
                        <p class="mt-1 text-3xl font-bold text-[#110090] dark:text-[#c1c1ff]">{{ $progress }}%</p>
                        <div class="mt-3 h-2 overflow-hidden rounded-full" :class="isDark ? 'bg-[#292934]' : 'bg-gray-100'">
                            <div class="h-full rounded-full bg-[#110090] dark:bg-[#f4bf27]" style="width: {{ $progress }}%"></div>
                        </div>
                        @if ($nextAccessible)
                            <a href="{{ route('cursos.lecciones.show', [$course, $nextLesson]) }}"
                                class="font-display mt-5 inline-flex w-full items-center justify-center rounded-xl bg-[#f4bf27] px-5 py-3 text-sm font-bold text-[#342600] transition hover:brightness-110">
                                Continuar: {{ Str::limit($nextLesson->title, 32) }}
                            </a>
                        @elseif ($progress === 100)
                            <p class="mt-5 rounded-xl bg-emerald-500/10 p-3 text-sm font-semibold text-emerald-700 dark:text-emerald-300">¡Completaste el curso!</p>
                        @else
                            <a href="{{ route('cursos.lecciones.show', [$course, $firstLesson]) }}"
                                class="font-display mt-5 inline-flex w-full items-center justify-center rounded-xl bg-[#f4bf27] px-5 py-3 text-sm font-bold text-[#342600] transition hover:brightness-110">
                                Ir al temario
                            </a>
                        @endif
                    @elseif ($user !== null)
                        <p class="font-display text-lg font-bold" :class="isDark ? 'text-[#e2e2f0]' : 'text-[#12121d]'">Inscribite al curso</p>
                        <p class="mt-2 text-sm leading-6" :class="isDark ? 'text-[#9999b3]' : 'text-[#4a4a6a]'">
                            Sumate para desbloquear todas las lecciones y guardar tu progreso.
                        </p>
                        <form method="POST" action="{{ route('cursos.inscribirse', $course) }}" class="mt-5">
                            @csrf
                            <button type="submit"
                                class="font-display inline-flex w-full items-center justify-center rounded-xl bg-[#f4bf27] px-5 py-3 text-sm font-bold text-[#342600] transition hover:brightness-110">
                                Inscribirme gratis
                            </button>
                        </form>
                    @else
                        <p class="font-display text-lg font-bold" :class="isDark ? 'text-[#e2e2f0]' : 'text-[#12121d]'">Empezá ahora</p>
                        <p class="mt-2 text-sm leading-6" :class="isDark ? 'text-[#9999b3]' : 'text-[#4a4a6a]'">
                            Iniciá sesión para inscribirte y guardar tu progreso. Las lecciones de preview son gratis.
                        </p>
                        <a href="{{ route('login') }}"
                            class="font-display mt-5 inline-flex w-full items-center justify-center rounded-xl bg-[#f4bf27] px-5 py-3 text-sm font-bold text-[#342600] transition hover:brightness-110">
                            Iniciar sesión
                        </a>
                    @endif

                    @if ($firstFreePreview && ! $course->is_premium)
                        <a href="{{ route('cursos.lecciones.show', [$course, $firstFreePreview]) }}"
                            class="mt-3 inline-flex w-full items-center justify-center rounded-xl border px-5 py-3 text-sm font-semibold transition"
                            :class="isDark ? 'border-[#3a3a55] text-[#e2e2f0] hover:border-[#f4bf27]/50 hover:text-[#f4bf27]' : 'border-gray-200 text-[#12121d] hover:border-[#110090]/30 hover:text-[#110090]'">
                            Ver clase de prueba
                        </a>
                    @endif
                </div>
            </aside>
        </div>
    </main>

    <script type="application/ld+json">{!! $structuredData !!}</script>
</x-layouts.public>
