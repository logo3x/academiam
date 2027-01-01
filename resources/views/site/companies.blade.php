<x-page title="Cupos para empresas" intro="Inscribe a tu equipo con una sola compra." width="max-w-3xl">
    <ol class="list-decimal space-y-3 pl-6">
        <li><strong>Elige el curso</strong> y selecciona "Para mi empresa" al comprar.</li>
        <li><strong>Indica la cantidad de cupos</strong> y paga en línea o por transferencia.</li>
        <li><strong>Envíanos la lista de participantes.</strong> Cada persona recibe un correo para crear su clave.</li>
        <li><strong>Cada participante estudia a su ritmo</strong> y descarga su constancia al aprobar.</li>
    </ol>
    <div class="mt-8 flex flex-wrap gap-3">
        <a href="{{ route('courses.index') }}" class="btn btn-primary">Ver cursos</a>
        <a href="{{ route('quote') }}" class="btn btn-secondary">Solicitar cotización</a>
    </div>
</x-page>
