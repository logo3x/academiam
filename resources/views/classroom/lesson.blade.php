@php
    $course = $enrollment->course;
    $embedUrl = App\Support\VideoEmbed::url($lesson->video_url);
    $position = $course->lessons->search(fn ($item) => $item->is($lesson)) + 1;
    $previous = $course->lessons->get($position - 2);
    $next = $course->lessons->get($position);
    $isCompleted = $enrollment->lessonCompletions->contains('lesson_id', $lesson->id);
@endphp
<x-classroom :$enrollment :active-lesson="$lesson" :title="$lesson->title">
    <div class="space-y-6">
        <p class="-mt-3 text-sm text-slate-care">Lección {{ $position }} de {{ $course->lessons->count() }}{{ $isCompleted ? ', vista' : '' }}</p>
        @if ($embedUrl)
            <iframe src="{{ $embedUrl }}" title="Video: {{ $lesson->title }}" class="aspect-video w-full rounded-lg bg-navy" allow="fullscreen; encrypted-media; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
        @elseif ($lesson->video_url)
            <a class="btn btn-secondary" href="{{ $lesson->video_url }}" target="_blank" rel="noopener noreferrer">Abrir el video en otra ventana</a>
        @endif

        @if ($lesson->audio_path)
            <figure>
                <figcaption class="text-sm font-medium">Audio de la lección</figcaption>
                <audio controls preload="none" class="mt-2 w-full" src="{{ route('classroom.file', [$course, $lesson, 'audio']) }}"></audio>
            </figure>
        @endif

        @if ($lesson->body)
            <div class="prose-care">{!! str($lesson->body)->sanitizeHtml() !!}</div>
        @endif

        @if ($lesson->pdf_path)
            <a class="btn btn-secondary" href="{{ route('classroom.file', [$course, $lesson, 'pdf']) }}" target="_blank"><x-heroicon-m-document-text class="size-5" aria-hidden="true" />Abrir la guía en PDF</a>
        @endif

        <div class="flex flex-row-reverse flex-wrap items-center justify-between gap-3 border-t border-line pt-6">
            @if ($isCompleted && ($next || $course->exam))
                <a class="btn btn-primary" href="{{ $next ? route('classroom.lesson', [$course, $next]) : route('exam.show', $course) }}">{{ $next ? 'Siguiente lección' : 'Ir a la evaluación' }}</a>
            @elseif (! $isCompleted)
                <form method="post" action="{{ route('classroom.complete', [$course, $lesson]) }}">
                    @csrf
                    <button class="btn btn-primary">{{ $next || $course->exam ? 'Marcar como vista y continuar' : 'Marcar como vista y terminar' }}</button>
                </form>
            @endif
            @if ($previous)
                <a class="btn btn-secondary" href="{{ route('classroom.lesson', [$course, $previous]) }}">Lección anterior</a>
            @endif
        </div>
    </div>
</x-classroom>
