<x-layouts.public
    :title="'Cursos — ' . config('app.name')"
    description="Cursos de desarrollo web con rutas guiadas, lecciones en video y progreso personal."
    :canonical="route('cursos')">
    <main class="mx-auto max-w-7xl px-6 py-12 lg:px-8 lg:py-16">
        <header class="max-w-3xl">
            <p class="font-display text-xs font-semibold uppercase tracking-[0.18em] text-[#f4bf27]">Programas</p>
            <h1 class="font-display mt-2 text-4xl font-bold tracking-tight lg:text-5xl" :class="isDark ? 'text-[#e2e2f0]' : 'text-[#12121d]'">
                Cursos
            </h1>
            <p class="mt-4 text-lg leading-8" :class="isDark ? 'text-[#b8b8ca]' : 'text-[#4a4a6a]'">
                Rutas guiadas para pasar de la teoría a proyectos reales. Inscribite, avanzá lección por lección y seguí tu progreso desde el dashboard.
            </p>
        </header>

        <nav class="mt-8 flex flex-wrap gap-2" aria-label="Filtrar cursos por nivel">
            <a href="{{ route('cursos') }}"
                class="rounded-full px-4 py-2 text-sm font-semibold transition"
                :class="isDark ? 'text-[#e2e2f0]' : 'text-[#12121d]'"
                @if ($selectedLevel === '') style="background-color:#110090;color:#fff" @endif>
                Todos
            </a>
            @foreach ($levels as $level)
                <a href="{{ route('cursos', ['nivel' => $level->value]) }}"
                    class="rounded-full border px-4 py-2 text-sm font-semibold transition"
                    :class="isDark ? 'border-[#3a3a55] text-[#b8b8ca] hover:border-[#f4bf27]/50 hover:text-[#f4bf27]' : 'border-gray-200 text-[#4a4a6a] hover:border-[#110090]/30 hover:text-[#110090]'"
                    @if ($selectedLevel === $level->value) style="background-color:#110090;color:#fff;border-color:#110090" @endif>
                    {{ $level->label() }}
                </a>
            @endforeach
        </nav>

        @if ($courses->isEmpty())
            <p class="mt-12 rounded-2xl border p-6 text-sm" :class="isDark ? 'border-[#3a3a55] bg-[#1b1b25] text-[#9999b3]' : 'border-gray-200 bg-white text-gray-500'">
                Todavía no hay cursos publicados con este filtro.
            </p>
        @else
            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($courses as $course)
                    <x-cursos.card :course="$course" />
                @endforeach
            </div>

            <div class="mt-10">
                {{ $courses->links() }}
            </div>
        @endif
    </main>
</x-layouts.public>
