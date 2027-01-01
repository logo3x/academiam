@php($course = $enrollment->course)
<x-classroom :$enrollment :title="'Resultado del intento '.$attempt->number">
    <div class="space-y-6">
        <div class="card">
            <p class="text-4xl font-bold">{{ $attempt->score }} %</p>
            <p class="mt-2">{{ $attempt->passed ? 'Aprobaste la evaluación.' : "No alcanzaste la nota mínima de {$attempt->passing_score} %." }}</p>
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
                <ol class="mt-3 divide-y divide-line border-y border-line">
                    @foreach ($attempt->questions as $index => $question)
                        @php($isCorrect = $exams->isCorrect($question, $attempt->answers[$index] ?? []))
                        <li class="py-4">
                            <p class="font-medium">{{ $question['statement'] }}</p>
                            <p class="mt-1 text-sm {{ $isCorrect ? 'text-green-800' : 'text-red-700' }}">{{ $isCorrect ? 'Correcta' : 'Incorrecta' }}</p>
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
