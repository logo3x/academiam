<x-page title="Crea tu cuenta" intro="Escribe tu nombre como debe aparecer en la constancia." width="max-w-2xl">
    <form method="post" action="{{ route('register') }}" class="card grid gap-5 sm:grid-cols-2">
        @csrf
        <x-field name="name" label="Nombre completo" autocomplete="name" class="sm:col-span-2" />
        <x-document-type />
        <x-field name="document_number" label="Número de documento" />
        <x-field name="email" label="Correo" type="email" autocomplete="email" />
        <x-field name="phone" label="Celular" type="tel" autocomplete="tel" />
        <x-field name="password" label="Clave" type="password" autocomplete="new-password" hint="Mínimo 10 caracteres, con letras y números." />
        <x-field name="password_confirmation" label="Repite la clave" type="password" autocomplete="new-password" />
        <div class="space-y-3 sm:col-span-2">
            <x-accept name="accept_policy">Autorizo el tratamiento de mis datos para: {{ Str::lcfirst(App\Enums\ConsentPurpose::Service->getLabel()) }}. Leí la <a class="text-brand underline" href="{{ route('pages.show', 'privacidad') }}" target="_blank">política de tratamiento de datos</a>.</x-accept>
            <x-accept name="accept_marketing" :required="false">Opcional. Autorizo el uso de mis datos para: {{ Str::lcfirst(App\Enums\ConsentPurpose::Marketing->getLabel()) }}.</x-accept>
        </div>
        <button class="btn btn-primary sm:col-span-2">Crear cuenta</button>
        <p class="text-sm sm:col-span-2">¿Ya tienes cuenta? <a class="text-brand underline" href="{{ route('login') }}">Ingresa</a></p>
    </form>
</x-page>
