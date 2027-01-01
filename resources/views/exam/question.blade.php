@php($isMultiple = $question['type'] === App\Enums\QuestionType::Multiple->value)
<x-layout :title="$enrollment->course->exam->title">
    <div class="border-b border-line">
        <div class="mx-auto flex max-w-4xl flex-wrap justify-between gap-3 px-4 py-4">
            <h1 class="font-semibold">{{ $enrollment->course->exam->title }}</h1>
            <p class="text-sm">Intento {{ $attempt->number }} de {{ $enrollment->allowedAttempts() }}
                @if ($attempt->expires_at)
                    <span class="ml-4">Tiempo restante: <strong role="timer" data-seconds-left="{{ max(0, (int) now()->diffInSeconds($attempt->expires_at)) }}">{{ now()->diff($attempt->expires_at)->format('%H:%I:%S') }}</strong></span>
                @endif
            </p>
        </div>
    </div>

    <form id="exam-form" method="post" action="{{ route('exam.answer', [$course, $attempt->id, $number]) }}" class="mx-auto max-w-4xl px-4 py-8">
        @csrf
        <p class="text-sm text-slate-care">Pregunta {{ $number }} de {{ $total }}</p>
        <div class="mt-2 h-2 rounded-full bg-line"><div class="h-2 rounded-full bg-brand" style="width: {{ intdiv($number * 100, $total) }}%"></div></div>

        <fieldset class="mt-8">
            <legend class="text-lg font-semibold whitespace-pre-line">{{ $question['statement'] }}</legend>
            @if ($isMultiple)
                <p class="mt-1 text-sm text-slate-care">Puede tener más de una respuesta correcta.</p>
            @endif
            <div class="mt-5 space-y-3">
                @foreach ($question['options'] as $index => $option)
                    <label class="flex min-h-12 items-center gap-3 rounded-md border border-line px-4 py-3 has-checked:border-brand has-checked:bg-sky-care has-checked:font-semibold">
                        <input type="{{ $isMultiple ? 'checkbox' : 'radio' }}" name="options[]" value="{{ $index }}" class="accent-brand" @checked(in_array($index, $selected, true))>
                        <span>{{ $option['text'] }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="mt-8 flex flex-row-reverse flex-wrap justify-between gap-3">
            <div class="flex flex-wrap gap-3">
                @if ($number < $total)
                    <button name="go" value="next" class="btn btn-primary">Siguiente</button>
                @else
                    <button name="go" value="finish" class="btn btn-primary">Terminar evaluación</button>
                @endif
            </div>
            @if ($number > 1)
                <button name="go" value="previous" class="btn btn-secondary">Anterior</button>
            @endif
        </div>
        <p class="mt-6 text-sm text-slate-care">{{ $pending === 0 ? 'Respondiste todas las preguntas.' : "Preguntas sin guardar respuesta: {$pending}." }} Las que dejes sin responder cuentan como incorrectas.</p>
    </form>
</x-layout>
