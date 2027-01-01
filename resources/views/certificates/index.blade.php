<x-page title="Mis constancias" :index="false">
    @if ($certificates->isEmpty())
        <x-empty :href="route('classroom.index')" action="Ir a mis cursos">Tus constancias aparecerán aquí cuando termines un curso.</x-empty>
    @else
    <ul class="divide-y divide-line border-y border-line">
        @foreach ($certificates as $certificate)
            <li class="flex flex-wrap items-center justify-between gap-3 py-4">
                <div>
                    <p class="font-semibold">{{ $certificate->course_title }}</p>
                    <p class="text-sm text-slate-care">Folio {{ $certificate->folio }}, {{ $certificate->issued_at->format('d/m/Y') }}</p>
                </div>
                @if ($certificate->status === App\Enums\CertificateStatus::Valid)
                    <div class="flex flex-wrap items-center gap-4">
                        <a class="link text-sm" href="{{ route('certificates.show', $certificate) }}">Ver verificación</a>
                        <a class="btn btn-primary" href="{{ route('certificates.download', $certificate) }}">Descargar constancia</a>
                    </div>
                @else
                    <x-badge :status="$certificate->status" />
                @endif
            </li>
        @endforeach
    </ul>
    @endif
</x-page>
