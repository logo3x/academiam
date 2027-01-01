<x-page title="Mis cursos" :index="false">
    @if ($enrollments->isEmpty())
        <x-empty :href="route('courses.index')" action="Ver cursos">Aún no tienes cursos activos.</x-empty>
    @else
        <div class="grid gap-6 md:grid-cols-2" data-reveal-children>
            @foreach ($enrollments as $enrollment)
                <article class="card flex flex-col gap-4">
                    <div>
                        <h2 class="text-lg font-semibold">{{ $enrollment->course->title }}</h2>
                        <p class="mt-1 text-sm text-slate-care">{{ $enrollment->nextStep() }}</p>
                    </div>
                    <x-progress :value="$enrollment->progress()" />
                    <div class="mt-auto flex flex-wrap gap-3">
                        @if ($enrollment->validCertificate)
                            <a class="btn btn-primary" href="{{ route('certificates.download', $enrollment->validCertificate) }}">Descargar constancia</a>
                            <a class="btn btn-secondary" href="{{ route('classroom.course', $enrollment->course) }}">Repasar</a>
                        @else
                            <a class="btn btn-primary" href="{{ route('classroom.course', $enrollment->course) }}">{{ $enrollment->progress() === 0 ? 'Empezar' : 'Continuar' }}</a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</x-page>
