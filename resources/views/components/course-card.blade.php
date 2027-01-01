@props(['course'])
@php($tones = ['bg-brand', 'bg-indigo-care', 'bg-slate-care'])
<article class="flex flex-col overflow-hidden rounded-lg border border-line bg-white">
    @if ($course->cover_path)
        <img src="{{ Storage::disk('public')->url($course->cover_path) }}" alt="" class="h-32 w-full object-cover" loading="lazy">
    @else
        <div class="flex h-32 items-center justify-center px-4 text-center text-sm font-semibold text-white {{ $tones[$course->category_id % 3] }}" aria-hidden="true">{{ $course->category->name }}</div>
    @endif
    <div class="flex flex-1 flex-col p-5">
        <h3 class="font-semibold"><a href="{{ route('courses.show', $course) }}" class="hover:text-brand hover:underline">{{ $course->title }}</a></h3>
        <p class="mt-2 text-sm text-slate-care">Virtual, {{ $course->hours }} horas. Constancia con QR</p>
        <div class="mt-auto flex items-center justify-between gap-3 pt-5">
            <p class="text-lg font-bold">{{ App\Support\Money::format($course->price) }}</p>
            <a href="{{ route('courses.show', $course) }}" class="btn btn-primary" aria-label="Ver el curso {{ $course->title }}">Ver curso</a>
        </div>
    </div>
</article>
