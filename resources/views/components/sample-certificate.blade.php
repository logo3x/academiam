@props(['course'])
<figure {{ $attributes }}>
    <div class="tilt relative rotate-2 rounded-sm bg-white p-2 text-navy shadow-2xl">
        <div class="border-2 border-indigo-care p-1">
            <div class="border border-line px-5 py-6 text-center sm:px-8">
                <img src="{{ asset('images/logo.png') }}" alt="" width="56" height="57" class="mx-auto">
                <p class="mt-3 text-lg font-bold">Constancia de asistencia</p>
                <p class="mt-3 text-xl font-semibold text-brand">Tu nombre completo</p>
                <p class="mt-2 text-sm">aprobó el curso virtual</p>
                <p class="mt-1 font-semibold text-balance">{{ $course?->title ?? 'Nombre del curso' }}</p>
                <div class="mt-5 flex items-end justify-between text-left text-xs">
                    <p>Intensidad: {{ $course?->hours ?? 40 }} horas<br>Folio: {{ config('academia.certificate_prefix') }}-{{ now()->year }}-000000</p>
                    <img src="{{ asset('images/qr-ejemplo.svg') }}" alt="" width="72" height="72">
                </div>
            </div>
        </div>
    </div>
    <figcaption class="mt-6 text-center text-sm text-white/85">Ejemplo. Cualquiera puede verificar la tuya con el código QR.</figcaption>
</figure>
