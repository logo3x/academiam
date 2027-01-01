@php
    $course = $enrollment->course;
    $embedUrl = App\Support\VideoEmbed::url($lesson->video_url);
    $position = $course->lessons->search(fn ($item) => $item->is($lesson)) + 1;
@endphp
<x-classroom :$enrollment :active-lesson="$lesson" :title="$position.'. '.$lesson->title">
    <div class="space-y-6">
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

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-6">
            <div>
                @if ($lesson->pdf_path)
                    <a class="btn btn-secondary" href="{{ route('classroom.file', [$course, $lesson, 'pdf']) }}" target="_blank">Guía en PDF</a>
                @endif
            </div>
            <form method="post" action="{{ route('classroom.complete', [$course, $lesson]) }}">
                @csrf
                <button class="btn btn-primary">Marcar como vista y continuar</button>
            </form>
        </div>
    </div>
</x-classroom>
