@php
    $canStudy = $enrollment?->grantsAccess() ?? false;
    $price = App\Support\Money::format($course->price);
    $buyUrl = route('checkout.create', ['curso', $course->slug]);
@endphp
<x-layout :title="$course->title" :description="$course->summary">
    <div class="bg-ink text-white">
        <div class="mx-auto max-w-6xl px-4 py-10 lg:py-14">
            <div class="lg:max-w-[calc(100%-24rem)]">
                <p class="enter text-sm"><a class="underline underline-offset-4" href="{{ route('courses.index') }}">Cursos</a> / <a class="underline underline-offset-4" href="{{ route('courses.index', ['categoria' => $course->category->slug]) }}">{{ $course->category->name }}</a></p>
                <h1 class="enter mt-4 text-3xl font-bold sm:text-4xl" style="--i: 1">{{ $course->title }}</h1>
                <p class="enter mt-4 text-lg text-white/85" style="--i: 2">{{ $course->summary }}</p>
                <dl class="enter mt-8 flex flex-wrap gap-x-10 gap-y-4" style="--i: 3">
                    @foreach (array_filter([
                        'Intensidad' => [$course->hours, 'horas'],
                        'Lecciones' => [$course->lessons->count(), ''],
                        'Nota mínima' => $course->exam ? [$course->exam->passing_score, '%'] : null,
                        'Modalidad' => [null, 'Virtual'],
                    ]) as $label => [$number, $unit])
                        <div><dt class="text-sm text-white/75">{{ $label }}</dt><dd class="text-xl font-semibold tabular-nums">@if ($number !== null)<span data-count>{{ $number }}</span> @endif{{ $unit }}</dd></div>
                    @endforeach
                </dl>
            </div>
        </div>
    </div>

    <div class="mx-auto grid max-w-6xl gap-10 px-4 lg:grid-cols-[1fr_21rem]">
        <aside class="-mt-4 lg:order-last lg:-mt-52">
            <div class="enter card space-y-4 shadow-lg lg:sticky lg:top-24" style="--i: 3">
                @if ($course->cover_path)
                    <img src="{{ Storage::disk('public')->url($course->cover_path) }}" alt="" class="w-full rounded-md">
                @endif
                @if ($canStudy)
                    <p class="font-semibold">Ya tienes acceso a este curso.</p>
                    <a href="{{ route('classroom.course', $course) }}" class="btn btn-primary w-full">Ir al curso</a>
                    <a href="{{ route('checkout.create', ['curso', $course->slug, 'purchase_for' => 'other']) }}" class="btn btn-secondary w-full">Comprar para otra persona</a>
                @else
                    {{-- En pantallas pequeñas el precio y el botón van en la barra fija inferior. --}}
                    <p class="hidden text-4xl font-bold lg:block">{{ $price }}</p>
                    <a href="{{ $buyUrl }}" class="btn btn-primary hidden w-full lg:flex">Comprar</a>
                    <a href="{{ route('checkout.create', ['curso', $course->slug, 'purchase_for' => 'company']) }}" class="link block text-center text-sm">Comprar cupos para mi empresa</a>
                @endif
                <ul @class(['space-y-2 text-sm', 'border-t border-line pt-4' => $canStudy, 'lg:border-t lg:border-line lg:pt-4' => ! $canStudy])>
                    @foreach (array_filter([
                        'Constancia con folio y código QR',
                        $course->exam ? "Hasta {$course->exam->max_attempts} intentos en la evaluación" : null,
                        $course->teacher ? "Docente: {$course->teacher->name}" : null,
                        config('academia.withdrawal_business_days').' días hábiles para el retracto',
                    ]) as $benefit)
                        <li class="flex gap-2"><x-heroicon-m-check class="mt-0.5 size-5 shrink-0 text-positive" aria-hidden="true" />{{ $benefit }}</li>
                    @endforeach
                </ul>
                <p class="text-sm text-slate-care">Educación informal. No conduce a título.</p>
            </div>
        </aside>

        <article class="min-w-0 space-y-10 lg:pt-10">
            @if ($course->description)
                <div class="prose-care">{!! str($course->description)->sanitizeHtml() !!}</div>
            @endif

            @if ($course->objectives)
                <section>
                    <h2 class="text-2xl font-semibold">Qué vas a aprender</h2>
                    <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach (preg_split('/\R+/', trim($course->objectives)) as $objective)
                            <li class="flex gap-2"><x-heroicon-m-check class="mt-0.5 size-5 shrink-0 text-positive" aria-hidden="true" /><span>{{ $objective }}</span></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @foreach (['audience' => 'A quién está dirigido', 'requirements' => 'Requisitos'] as $attribute => $heading)
                @if ($course->{$attribute})
                    <section>
                        <h2 class="text-2xl font-semibold">{{ $heading }}</h2>
                        <p class="mt-3 max-w-[68ch] whitespace-pre-line">{{ $course->{$attribute} }}</p>
                    </section>
                @endif
            @endforeach

            <section>
                <h2 class="text-2xl font-semibold">Contenido</h2>
                <ol class="mt-4 divide-y divide-line border-y border-line">
                    @foreach ($course->lessons as $lesson)
                        <li class="flex justify-between gap-4 py-3.5"><span>{{ $loop->iteration }}. {{ $lesson->title }}</span><span class="shrink-0 text-sm text-slate-care">{{ $lesson->formats() }}</span></li>
                    @endforeach
                    @if ($course->exam)
                        <li class="flex justify-between gap-4 py-3.5 font-semibold"><span>{{ $course->exam->title }}</span><span class="shrink-0 text-sm font-normal text-slate-care">{{ $course->exam->time_limit_minutes ? "{$course->exam->time_limit_minutes} minutos" : 'Sin límite de tiempo' }}</span></li>
                    @endif
                </ol>
            </section>
        </article>
    </div>

    @unless ($canStudy)
        <div class="sticky bottom-0 z-10 mt-10 border-t border-line bg-surface lg:hidden">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
                <p class="text-xl font-bold">{{ $price }}</p>
                <a href="{{ $buyUrl }}" class="btn btn-primary">Comprar</a>
            </div>
        </div>
    @endunless
</x-layout>
