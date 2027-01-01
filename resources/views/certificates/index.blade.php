<x-page title="Mis constancias">
    <ul class="divide-y divide-line border-y border-line">
        @forelse ($certificates as $certificate)
            <li class="flex flex-wrap items-center justify-between gap-3 py-4">
                <div>
                    <p class="font-semibold">{{ $certificate->course_title }}</p>
                    <p class="text-sm text-slate-care">Folio {{ $certificate->folio }}, {{ $certificate->issued_at->format('d/m/Y') }}</p>
                </div>
                @if ($certificate->status === App\Enums\CertificateStatus::Valid)
                    <a class="btn btn-primary" href="{{ route('certificates.download', $certificate) }}">Descargar constancia</a>
                @else
                    <x-badge :status="$certificate->status" />
                @endif
            </li>
        @empty
            <li class="py-4">Tus constancias aparecerán aquí cuando termines un curso. <a class="text-brand underline" href="{{ route('classroom.index') }}">Ir a mis cursos</a>.</li>
        @endforelse
    </ul>
</x-page>
