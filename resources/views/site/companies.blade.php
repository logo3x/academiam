<x-page title="Cupos para empresas" intro="Inscribe a tu equipo con una sola compra.">
    <ol class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4" data-reveal-children>
        @foreach ([
            'Elige el curso' => 'Selecciona "Para mi empresa" al comprar.',
            'Paga los cupos' => 'Indica la cantidad y paga en línea o por transferencia.',
            'Envíanos la lista' => 'Cada participante recibe un correo para crear su clave.',
            'Tu equipo estudia' => 'Cada persona avanza a su ritmo y descarga su constancia al aprobar.',
        ] as $step => $detail)
            <li class="border-t-4 border-brand pt-4">
                <h2 class="text-lg font-semibold">{{ $loop->iteration }}. {{ $step }}</h2>
                <p class="mt-1 text-slate-care">{{ $detail }}</p>
            </li>
        @endforeach
    </ol>
    <div class="mt-10 flex flex-wrap gap-3">
        <a href="{{ route('courses.index') }}" class="btn btn-primary">Ver cursos</a>
        <a href="{{ route('quote') }}" class="btn btn-secondary">Solicitar cotización</a>
    </div>
</x-page>
