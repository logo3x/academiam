@props(['enrollment', 'title', 'activeLesson' => null])
@php
    $course = $enrollment->course;
    $completed = $enrollment->lessonCompletions->pluck('lesson_id');
    $item = 'flex items-center gap-3 rounded-md px-3 py-2.5 transition-colors hover:bg-surface';
@endphp
<x-layout :title="$title" :index="false">
    <div class="mx-auto grid max-w-6xl lg:grid-cols-[18rem_1fr]">
        <div class="order-2 min-w-0 p-4 sm:p-8">
            <div class="mb-6 lg:hidden">
                <p class="text-sm font-medium">{{ $course->title }}</p>
                <div class="mt-2"><x-progress :value="$enrollment->progress()" /></div>
                <a href="#contenido-curso" class="link mt-2 inline-block text-sm">Ver el contenido del curso</a>
            </div>
            <h1 class="text-xl font-bold sm:text-2xl">{{ $title }}</h1>
            <div class="mt-5">{{ $slot }}</div>
        </div>
        <nav id="contenido-curso" aria-label="Contenido del curso" class="order-3 bg-mist p-5 lg:order-1 lg:min-h-[36rem]">
            <p class="font-semibold">{{ $course->title }}</p>
            <div class="mt-3"><x-progress :value="$enrollment->progress()" /></div>
            <ol class="mt-5 space-y-1 text-sm">
                @foreach ($course->lessons as $lesson)
                    <li>
                        <a href="{{ route('classroom.lesson', [$course, $lesson]) }}" @class([$item, 'bg-sky-care font-semibold' => $activeLesson?->is($lesson)]) @if ($activeLesson?->is($lesson)) aria-current="page" @endif>
                            <span aria-hidden="true" @class(['flex size-5 shrink-0 items-center justify-center rounded-full border text-xs', 'border-positive bg-approved text-white' => $completed->contains($lesson->id), 'border-slate-400' => ! $completed->contains($lesson->id)])>{{ $completed->contains($lesson->id) ? '✓' : '' }}</span>
                            <span>{{ $loop->iteration }}. {{ $lesson->title }}@if ($completed->contains($lesson->id))<span class="sr-only"> (vista)</span>@endif</span>
                        </a>
                    </li>
                @endforeach
                @if ($course->exam)
                    <li>
                        <a href="{{ route('exam.show', $course) }}" @class([$item, 'bg-sky-care font-semibold' => request()->routeIs('exam.*')])>
                            <span aria-hidden="true" @class(['flex size-5 shrink-0 items-center justify-center rounded-full border text-xs', 'border-positive bg-approved text-white' => $enrollment->hasPassedExam(), 'border-slate-400' => ! $enrollment->hasPassedExam()])>{{ $enrollment->hasPassedExam() ? '✓' : '' }}</span>
                            <span>{{ $course->exam->title }}</span>
                        </a>
                    </li>
                @endif
                <li class="px-3 py-2 text-slate-care">
                    @if ($enrollment->validCertificate)
                        <a class="link" href="{{ route('certificates.download', $enrollment->validCertificate) }}">Descargar constancia</a>
                    @else
                        Constancia (se habilita al {{ $course->exam ? 'aprobar' : 'terminar' }})
                    @endif
                </li>
            </ol>
        </nav>
    </div>
</x-layout>
