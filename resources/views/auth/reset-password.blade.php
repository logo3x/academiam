<x-page :$title width="max-w-md" :index="false">
    <form method="post" action="{{ $action }}" class="card space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" label="Correo" type="email" :value="$email" autocomplete="email" readonly />
        <x-field name="password" label="Clave" type="password" autocomplete="new-password" hint="Mínimo 10 caracteres, con letras y números." />
        <x-field name="password_confirmation" label="Repite la clave" type="password" autocomplete="new-password" />
        <button class="btn btn-primary w-full">Guardar clave</button>
    </form>
</x-page>
