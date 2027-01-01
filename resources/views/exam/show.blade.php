@php($course = $enrollment->course)
<x-classroom :$enrollment :title="$exam->title">
    <div class="space-y-6">
        @if ($exam->instructions)
            <p class="whitespace-pre-line">{{ $exam->instructions }}</p>
        @endif
        <dl class="grid gap-4 sm:grid-cols-3">
            <div class="border-t-4 border-brand pt-3"><dt class="text-sm text-slate-care">Nota mínima</dt><dd class="text-xl font-bold">{{ $exam->passing_score }} %</dd></div>
            <div class="border-t-4 border-brand pt-3"><dt class="text-sm text-slate-care">Tiempo</dt><dd class="text-xl font-bold">{{ $exam->time_limit_minutes ? "{$exam->time_limit_minutes} minutos" : 'Sin límite' }}</dd></div>
            <div class="border-t-4 border-brand pt-3"><dt class="text-sm text-slate-care">Intentos disponibles</dt><dd class="text-xl font-bold">{{ $enrollment->remainingAttempts() }} de {{ $enrollment->allowedAttempts() }}</dd></div>
        </dl>

        @if ($enrollment->hasPassedExam())
            <p class="rounded-md bg-approved-soft p-4 text-approved">Aprobaste esta evaluación.</p>
        @elseif ($openAttempt)
            <a class="btn btn-primary" href="{{ route('exam.question', [$course, $openAttempt->id, 1]) }}">Continuar el intento {{ $openAttempt->number }}</a>
        @elseif (! $enrollment->hasCompletedLessons())
            <p class="rounded-md bg-amber-100 p-4 text-amber-900">Completa todas las lecciones para habilitar la evaluación.</p>
        @elseif ($enrollment->remainingAttempts() === 0)
            <p class="rounded-md bg-amber-100 p-4 text-amber-900">Usaste todos los intentos. <a class="underline" href="{{ route('contact') }}">Escríbenos</a> si necesitas uno adicional.</p>
        @else
            <form method="post" action="{{ route('exam.start', $course) }}">
                @csrf
                @if ($exam->time_limit_minutes)
                    <p class="mb-4">El tiempo empieza al iniciar y no se detiene si cierras la página.</p>
                @endif
                <button class="btn btn-primary">Iniciar evaluación</button>
            </form>
        @endif

        @php($finished = $enrollment->examAttempts->whereNotNull('submitted_at'))
        @if ($finished->isNotEmpty())
            <div>
                <h2 class="font-semibold">Intentos anteriores</h2>
                <ul class="mt-2 divide-y divide-line border-y border-line">
                    @foreach ($finished as $attempt)
                        <li class="flex justify-between gap-3 py-3"><a class="link" href="{{ route('exam.result', [$course, $attempt->id]) }}">Intento {{ $attempt->number }}</a><span>{{ $attempt->score }} %, {{ $attempt->passed ? 'aprobado' : 'no aprobado' }}</span></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</x-classroom>
