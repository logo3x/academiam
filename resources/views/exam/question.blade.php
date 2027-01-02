@php($isMultiple = $question['type'] === App\Enums\QuestionType::Multiple->value)
<x-layout :title="$enrollment->course->exam->title" :index="false">
    <form id="exam-form" method="post" action="{{ route('exam.answer', [$course, $attempt->id, $number]) }}" data-pending-others="{{ $pendingOthers }}">
        @csrf
        <div class="sticky top-16 z-10 border-b border-line bg-mist">
            <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-x-6 gap-y-1 px-4 py-3">
                <h1 class="font-semibold">{{ $enrollment->course->exam->title }}</h1>
                <div class="flex items-center gap-4 text-sm">
                    <p>Intento {{ $attempt->number }} de {{ $enrollment->allowedAttempts() }}</p>
                    @if ($attempt->expires_at)
                        <p class="rounded-md bg-surface px-3 py-1">Tiempo <strong role="timer" class="tabular-nums" data-seconds-left="{{ max(0, (int) now()->diffInSeconds($attempt->expires_at)) }}">{{ now()->diff($attempt->expires_at)->format('%H:%I:%S') }}</strong></p>
                    @endif
                </div>
            </div>
        </div>

        <div class="mx-auto grid max-w-5xl gap-10 px-4 py-8 lg:grid-cols-[1fr_15rem]">
            <div>
                <p class="text-sm text-slate-care">Pregunta {{ $number }} de {{ $total }}</p>
                <fieldset class="mt-3">
                    <legend class="text-xl font-semibold whitespace-pre-line">{{ $question['statement'] }}</legend>
                    @if ($isMultiple)
                        <p class="mt-2 text-sm text-slate-care">Puede tener más de una respuesta correcta.</p>
                    @endif
                    <div class="mt-5 space-y-3">
                        @foreach ($question['options'] as $index => $option)
                            <label class="choice">
                                <input type="{{ $isMultiple ? 'checkbox' : 'radio' }}" name="options[]" value="{{ $index }}" class="size-4 shrink-0 accent-brand" @checked(in_array($index, $selected, true))>
                                <span>{{ $option['text'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="mt-8 flex flex-row-reverse flex-wrap justify-between gap-3">
                    @if ($number < $total)
                        <button name="go" value="next" class="btn btn-primary">Guardar y seguir</button>
                    @else
                        <button name="go" value="finish" class="btn btn-primary">Terminar evaluación</button>
                    @endif
                    @if ($number > 1)
                        <button name="go" value="previous" class="btn btn-secondary">Anterior</button>
                    @endif
                </div>
            </div>

            <section aria-labelledby="preguntas" class="border-t border-line pt-6 lg:border-t-0 lg:pt-0">
                <h2 id="preguntas" class="font-semibold">Preguntas</h2>
                <ol class="mt-3 flex flex-wrap gap-2">
                    @foreach ($answered as $index => $isAnswered)
                        <li>
                            <button name="go" value="{{ $index + 1 }}" @class(['size-11 rounded-md border text-sm font-semibold transition-colors', 'ring-2 ring-navy ring-offset-2 ring-offset-mist' => $index + 1 === $number, 'border-brand bg-brand text-white' => $isAnswered, 'border-slate-400 bg-surface hover:bg-sky-care' => ! $isAnswered])
                                @if ($index + 1 === $number) aria-current="true" @endif
                                aria-label="Pregunta {{ $index + 1 }}, {{ $isAnswered ? 'respondida' : 'sin responder' }}">{{ $index + 1 }}</button>
                        </li>
                    @endforeach
                </ol>
                <p class="mt-4 text-sm text-slate-care">En azul, las respondidas. Tu respuesta se guarda al cambiar de pregunta.</p>
                @if ($number < $total)
                    <button name="go" value="finish" class="btn btn-secondary mt-4">Terminar evaluación</button>
                @endif
            </section>
        </div>
    </form>
</x-layout>
