<x-page title="Autorización de datos personales" width="max-w-xl">
    <form method="post" action="{{ route('consent.store') }}" class="card space-y-5">
        @csrf
        <p>Antes de continuar necesitamos tu autorización (Ley 1581 de 2012). Puedes consultar, corregir o retirar tus datos desde <a class="text-brand underline" href="{{ route('pqr') }}">PQR y datos personales</a>.</p>
        <x-accept name="accept_policy">Autorizo el tratamiento de mis datos para: {{ Str::lcfirst(App\Enums\ConsentPurpose::Service->getLabel()) }}. Leí la <a class="text-brand underline" href="{{ route('pages.show', 'privacidad') }}" target="_blank">política de tratamiento de datos</a>.</x-accept>
        <button class="btn btn-primary">Aceptar y continuar</button>
    </form>
</x-page>
