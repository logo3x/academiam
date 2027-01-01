<x-page title="Mis cursos">
    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($enrollments as $enrollment)
            <article class="card flex flex-col gap-4">
                <h2 class="font-semibold">{{ $enrollment->course->title }}</h2>
                <x-progress :value="$enrollment->progress()" />
                <div class="mt-auto flex flex-wrap gap-3">
                    <a class="btn {{ $enrollment->validCertificate ? 'btn-secondary' : 'btn-primary' }}" href="{{ route('classroom.course', $enrollment->course) }}">{{ $enrollment->validCertificate ? 'Repasar' : 'Continuar' }}</a>
                    @if ($enrollment->validCertificate)
                        <a class="btn btn-primary" href="{{ route('certificates.download', $enrollment->validCertificate) }}">Descargar constancia</a>
                    @endif
                </div>
            </article>
        @empty
            <p class="sm:col-span-2">Aún no tienes cursos activos. <a class="text-brand underline" href="{{ route('courses.index') }}">Ver cursos</a>.</p>
        @endforelse
    </div>
</x-page>
