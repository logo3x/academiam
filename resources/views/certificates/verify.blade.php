<x-page title="Verificar constancia" intro="Escribe el folio o escanea el código QR del documento." width="max-w-xl">
    <form action="{{ route('certificates.search') }}" class="flex items-end gap-3">
        <div class="flex-1">
            <label for="folio" class="text-sm font-medium">Folio</label>
            <input id="folio" name="folio" value="{{ $folio }}" class="input uppercase" maxlength="30" placeholder="{{ config('academia.certificate_prefix') }}-2027-000001" required>
        </div>
        <button class="btn btn-primary">Verificar</button>
    </form>

    @if ($certificate)
        <div class="card mt-6">
            <x-badge :status="$certificate->status" />
            <dl class="mt-4 space-y-4">
                @foreach ([
                    'Folio' => $certificate->folio,
                    'Participante' => $certificate->maskedHolderName(),
                    'Curso' => $certificate->course_title,
                    'Intensidad' => "{$certificate->hours} horas",
                    'Fecha' => $certificate->completed_on->translatedFormat('j \d\e F \d\e Y'),
                ] as $label => $value)
                    <div><dt class="text-sm text-slate-care">{{ $label }}</dt><dd class="font-semibold">{{ $value }}</dd></div>
                @endforeach
            </dl>
            @if ($certificate->status !== App\Enums\CertificateStatus::Valid)
                <p class="mt-4 rounded-md bg-amber-100 p-4 text-amber-900">Este documento ya no es válido.@if ($certificate->replacement) Fue reemplazado por el folio {{ $certificate->replacement->folio }}.@endif</p>
            @endif
        </div>
    @elseif ($folio !== '')
        <p role="alert" class="mt-6 rounded-md bg-red-100 p-4 text-red-900">No existe una constancia con ese folio. Revisa que esté completo.</p>
    @endif
</x-page>
