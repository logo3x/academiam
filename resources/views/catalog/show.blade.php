<x-layout :title="$course->title" :description="$course->summary">
    <div class="mx-auto grid max-w-6xl gap-10 px-4 py-10 lg:grid-cols-[1fr_20rem]">
        <article>
            <p class="text-sm"><a class="text-brand underline" href="{{ route('courses.index', ['categoria' => $course->category->slug]) }}">{{ $course->category->name }}</a></p>
            <h1 class="mt-2 text-2xl font-bold sm:text-3xl">{{ $course->title }}</h1>
            <p class="mt-3 text-lg text-slate-care">{{ $course->summary }}</p>

            @if ($course->description)
                <div class="prose-care mt-8">{!! str($course->description)->sanitizeHtml() !!}</div>
            @endif

            @foreach (['objectives' => 'Qué vas a aprender', 'audience' => 'A quién está dirigido', 'requirements' => 'Requisitos'] as $attribute => $heading)
                @if ($course->{$attribute})
                    <h2 class="mt-8 text-xl font-semibold">{{ $heading }}</h2>
                    <p class="mt-2 whitespace-pre-line">{{ $course->{$attribute} }}</p>
                @endif
            @endforeach

            <h2 class="mt-8 text-xl font-semibold">Contenido</h2>
            <ol class="mt-3 divide-y divide-line border-y border-line">
                @foreach ($course->lessons as $lesson)
                    <li class="py-3">{{ $loop->iteration }}. {{ $lesson->title }}</li>
                @endforeach
                @if ($course->exam)
                    <li class="py-3">{{ $course->exam->title }}. Nota mínima: {{ $course->exam->passing_score }} %. Intentos: {{ $course->exam->max_attempts }}</li>
                @endif
            </ol>
        </article>

        <aside class="lg:order-last">
            <div class="card space-y-4 lg:sticky lg:top-6">
                @if ($course->cover_path)
                    <img src="{{ Storage::disk('public')->url($course->cover_path) }}" alt="" class="w-full rounded-md">
                @endif
                <p class="text-3xl font-bold">{{ App\Support\Money::format($course->price) }}</p>
                @if ($enrollment?->grantsAccess())
                    <a href="{{ route('classroom.course', $course) }}" class="btn btn-primary w-full">Ir al curso</a>
                    <a href="{{ route('checkout.create', ['curso', $course->slug, 'purchase_for' => 'other']) }}" class="btn btn-secondary w-full">Comprar para otra persona</a>
                @else
                    <a href="{{ route('checkout.create', ['curso', $course->slug]) }}" class="btn btn-primary w-full">Comprar</a>
                @endif
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-care">Modalidad</dt><dd>Virtual</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-care">Intensidad</dt><dd>{{ $course->hours }} horas</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-care">Lecciones</dt><dd>{{ $course->lessons->count() }}</dd></div>
                    @if ($course->teacher)
                        <div class="flex justify-between gap-3"><dt class="text-slate-care">Docente</dt><dd class="text-right">{{ $course->teacher->name }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-3"><dt class="text-slate-care">Al aprobar</dt><dd>Constancia con QR</dd></div>
                </dl>
                <p class="text-sm text-slate-care">Educación informal. Da lugar a constancia de asistencia y no conduce a título.</p>
            </div>
        </aside>
    </div>
</x-layout>
