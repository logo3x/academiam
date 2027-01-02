<x-page title="Mi cuenta" width="max-w-2xl" :index="false">
    <form method="post" action="{{ route('account.update') }}" class="card grid gap-5 sm:grid-cols-2">
        @csrf
        @method('put')
        <h2 class="text-lg font-semibold sm:col-span-2">Mis datos</h2>
        <x-field name="name" label="Nombre completo" :value="$user->name" class="sm:col-span-2" autocomplete="name" hint="Así aparecerá en las próximas constancias. Para corregir una ya expedida, radica una PQR." />
        <x-document-type :value="$user->document_type" />
        <x-field name="document_number" label="Número de documento" :value="$user->document_number" />
        <x-field name="phone" label="Celular" type="tel" :value="$user->phone" autocomplete="tel" />
        <div>
            <p class="text-sm font-medium">Correo</p>
            <p class="mt-3">{{ $user->email }}</p>
        </div>
        <div class="sm:col-span-2">
            <x-accept name="accept_marketing" :required="false" :checked="$acceptsMarketing">Autorizo el uso de mis datos para: {{ Str::lcfirst(App\Enums\ConsentPurpose::Marketing->getLabel()) }}.</x-accept>
        </div>
        <button class="btn btn-primary sm:col-span-2">Guardar datos</button>
    </form>

    <form method="post" action="{{ route('account.password') }}" class="card mt-6 space-y-5">
        @csrf
        @method('put')
        <h2 class="text-lg font-semibold">Cambiar clave</h2>
        <x-field name="current_password" label="Clave actual" type="password" autocomplete="current-password" />
        <x-field name="password" label="Clave nueva" type="password" autocomplete="new-password" hint="Mínimo 10 caracteres, con letras y números." />
        <x-field name="password_confirmation" label="Repite la clave nueva" type="password" autocomplete="new-password" />
        <button class="btn btn-primary">Cambiar clave</button>
    </form>
</x-page>
