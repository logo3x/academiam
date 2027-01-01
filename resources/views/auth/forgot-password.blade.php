<x-page title="Recupera tu clave" intro="Te enviaremos un enlace para crear una nueva." width="max-w-md" :index="false">
    <form method="post" action="{{ route('password.email') }}" class="card space-y-5">
        @csrf
        <x-field name="email" label="Correo" type="email" autocomplete="email" />
        <button class="btn btn-primary w-full">Enviar enlace</button>
    </form>
</x-page>
