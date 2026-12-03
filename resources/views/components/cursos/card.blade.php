@props(['course'])

<article class="group relative flex h-full flex-col rounded-2xl border p-5 transition hover:-translate-y-1 hover:shadow-xl motion-reduce:transform-none focus-within:ring-2 focus-within:ring-[#f4bf27] focus-within:ring-offset-2"
    :class="isDark ? 'border-[#3a3a55] bg-[#1b1b25] hover:border-[#f4bf27]/50 focus-within:ring-offset-[#1b1b25]' : 'border-gray-200 bg-white hover:border-[#110090]/30 focus-within:ring-offset-white'">
    <div class="flex flex-wrap items-center gap-2">
        <span class="rounded-full bg-[#110090]/10 px-2.5 py-1 text-xs font-semibold text-[#110090] dark:bg-[#c1c1ff]/15 dark:text-[#c1c1ff]">
            {{ $course->level->label() }}
        </span>
        @if ($course->is_featured)
            <span class="rounded-full bg-[#f4bf27]/20 px-2.5 py-1 text-xs font-semibold text-[#7a5c00] dark:text-[#f4bf27]">Destacado</span>
        @endif
        @if ($course->is_premium)
            <span class="rounded-full bg-[#3b2068]/10 px-2.5 py-1 text-xs font-semibold text-[#5b3d99] dark:bg-[#3b2068] dark:text-[#d3bbff]">Premium</span>
        @endif
    </div>

    <h3 class="font-display mt-3 text-lg font-bold leading-tight" :class="isDark ? 'text-[#e2e2f0]' : 'text-[#12121d]'">
        <a href="{{ route('cursos.show', $course) }}" class="after:absolute after:inset-0 focus:outline-none">{{ $course->title }}</a>
    </h3>

    <p class="mt-3 line-clamp-3 text-sm leading-6" :class="isDark ? 'text-[#b8b8ca]' : 'text-[#4a4a6a]'">
        {{ Str::limit(strip_tags($course->description), 150) }}
    </p>

    <div class="mt-auto flex items-center justify-between gap-3 pt-5 text-xs" :class="isDark ? 'text-[#9999b3]' : 'text-gray-500'">
        <span>{{ $course->lessons->count() }} lecciones · {{ $course->durationLabel() }}</span>
        <span class="font-semibold text-[#110090] dark:text-[#c1c1ff]">Ver curso <span aria-hidden="true">→</span></span>
    </div>
</article>
