@php($course = $enrollment->course)
<x-classroom :$enrollment :title="'Resultado del intento '.$attempt->number">
    <div class="space-y-6">
        <div class="card relative overflow-hidden" @if ($attempt->passed) data-celebrate @endif>
            <p @class(['text-xl font-semibold', 'text-approved' => $attempt->passed])>{{ $attempt->passed ? 'Aprobaste la evaluación' : 'No alcanzaste la nota mínima' }}</p>
            <p class="mt-2 text-6xl font-bold tabular-nums"><span data-count>{{ $attempt->score }}</span> %</p>
            <div class="relative mt-5 h-3 rounded-full bg-line" aria-hidden="true">
                <div class="bar-fill h-3 rounded-full {{ $attempt->passed ? 'bg-approved' : 'bg-slate-care' }}" style="width: {{ $attempt->score }}%"></div>
                <div class="absolute -inset-y-1.5 w-0.5 bg-navy" style="left: {{ $attempt->passing_score }}%"></div>
            </div>
            <p class="mt-3 text-sm text-slate-care">Nota mínima: {{ $attempt->passing_score }} %</p>
            <div class="mt-5 flex flex-wrap gap-3">
                @if ($enrollment->validCertificate)
                    <a class="btn btn-primary" href="{{ route('certificates.download', $enrollment->validCertificate) }}">Descargar constancia</a>
                @elseif (! $attempt->passed)
                    <a class="btn btn-primary" href="{{ route('exam.show', $course) }}">{{ $enrollment->remainingAttempts() > 0 ? 'Intentar de nuevo' : 'Ver mis intentos' }}</a>
                @else
                    <a class="btn btn-primary" href="{{ route('classroom.course', $course) }}">Completar lecciones pendientes</a>
                @endif
            </div>
        </div>

        @if ($attempt->passed)
            <div>
                <h2 class="font-semibold">Retroalimentación</h2>
                <ol class="mt-3 divide-y divide-line border-y border-line" data-reveal-children>
                    @foreach ($attempt->questions as $index => $question)
                        @php($isCorrect = $exams->isCorrect($question, $attempt->answers[$index] ?? []))
                        <li class="py-4">
                            <p class="font-medium">{{ $question['statement'] }}</p>
                            <p class="mt-1 text-sm font-semibold {{ $isCorrect ? 'text-approved' : 'text-red-700' }}">{{ $isCorrect ? 'Correcta' : 'Incorrecta' }}</p>
                            @unless ($isCorrect)
                                <p class="text-sm">Respuesta: {{ collect($question['options'])->where('is_correct', true)->pluck('text')->implode('; ') }}</p>
                            @endunless
                            @if ($question['explanation'])
                                <p class="mt-1 text-sm text-slate-care">{{ $question['explanation'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif
    </div>
</x-classroom>
