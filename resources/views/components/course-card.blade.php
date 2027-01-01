@props(['course', 'heading' => 'h3'])
@php($tones = ['bg-brand', 'bg-indigo-care', 'bg-slate-care'])
<article class="group relative flex flex-col overflow-hidden rounded-lg border border-line bg-white lift has-[a:focus-visible]:outline-2 has-[a:focus-visible]:outline-offset-2 has-[a:focus-visible]:outline-brand">
    @if ($course->cover_path)
        <img src="{{ Storage::disk('public')->url($course->cover_path) }}" alt="" class="h-36 w-full object-cover transition-transform duration-500 ease-out motion-safe:group-hover:scale-105" loading="lazy">
    @else
        <div class="flex h-36 items-end justify-between gap-4 p-5 text-white {{ $tones[$course->category_id % 3] }}">
            <p class="text-sm font-medium">{{ $course->category->name }}</p>
            <p class="text-right leading-none"><span class="inline-block origin-bottom-right text-6xl font-bold transition-transform duration-300 ease-out motion-safe:group-hover:scale-110">{{ $course->hours }}</span> <span class="text-sm">horas</span></p>
        </div>
    @endif
    <div class="flex flex-1 flex-col p-5">
        <{{ $heading }} class="text-lg font-semibold"><a href="{{ route('courses.show', $course) }}" class="outline-none after:absolute after:inset-0 group-hover:text-brand">{{ $course->title }}</a></{{ $heading }}>
        <p class="mt-2 line-clamp-2 text-sm text-slate-care">{{ $course->summary }}</p>
        <div class="mt-auto flex items-center justify-between gap-3 pt-5">
            <p class="text-xl font-bold">{{ App\Support\Money::format($course->price) }}</p>
            <span class="flex items-center gap-1 text-sm font-semibold text-brand" aria-hidden="true">{{ $course->cover_path ? "{$course->hours} horas, ver curso" : 'Ver curso' }}<x-heroicon-m-arrow-right class="nudge size-4" /></span>
        </div>
    </div>
</article>
