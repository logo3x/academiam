<x-page title="Verificar constancia" intro="Escribe el folio o escanea el código QR del documento." width="max-w-2xl" :index="false">
    <form action="{{ route('certificates.search') }}" class="flex items-end gap-3">
        <div class="flex-1">
            <label for="folio" class="text-sm font-medium">Folio</label>
            <input id="folio" name="folio" value="{{ $folio }}" class="input uppercase" maxlength="30" placeholder="{{ config('academia.certificate_prefix') }}-2027-000001" required>
        </div>
        <button class="btn btn-primary">Verificar</button>
    </form>

    @if ($certificate)
        @php($isValid = $certificate->status === App\Enums\CertificateStatus::Valid)
        <div class="enter mt-8 overflow-hidden rounded-lg border border-line">
            <div @class(['flex items-center gap-3 px-6 py-4', 'bg-approved text-white' => $isValid, 'bg-amber-100 text-amber-900' => ! $isValid])>
                @if ($isValid)
                    <x-heroicon-s-check-badge class="enter-pop size-8 shrink-0" style="--i: 3" aria-hidden="true" />
                @else
                    <x-heroicon-s-exclamation-triangle class="size-8 shrink-0" aria-hidden="true" />
                @endif
                <div>
                    <h2 class="text-xl font-semibold">{{ $certificate->status->getLabel() }}</h2>
                    <p class="text-sm">@if ($isValid) Este documento fue expedido por {{ App\Models\Setting::read('company_name') }}. @else Este documento ya no es válido.@if ($certificate->replacement) Fue reemplazado por el folio {{ $certificate->replacement->folio }}.@endif @endif</p>
                </div>
            </div>
            <dl class="grid gap-5 p-6 sm:grid-cols-2">
                @foreach ([
                    'Folio' => $certificate->folio,
                    'Participante' => $certificate->maskedHolderName(),
                    'Curso' => $certificate->course_title,
                    'Intensidad' => "{$certificate->hours} horas",
                    'Fecha' => $certificate->completed_on->translatedFormat('j \d\e F \d\e Y'),
                ] as $label => $value)
                    <div @class(['sm:col-span-2' => $label === 'Curso'])><dt class="text-sm text-slate-care">{{ $label }}</dt><dd class="font-semibold">{{ $value }}</dd></div>
                @endforeach
            </dl>
        </div>
    @elseif (request()->has('folio') && $folio === '')
        <p role="alert" class="mt-6 rounded-md bg-amber-100 p-4 text-amber-900">Escribe el folio que aparece en la constancia.</p>
    @elseif ($folio !== '')
        <p role="alert" class="mt-6 rounded-md bg-red-100 p-4 text-red-900">No existe una constancia con ese folio. Revisa que esté completo.</p>
    @endif
</x-page>
