<x-page title="Ingresa a tu cuenta" width="max-w-md">
    <form method="post" action="{{ route('login') }}" class="card space-y-5">
        @csrf
        <x-field name="email" label="Correo" type="email" autocomplete="email" />
        <x-field name="password" label="Clave" type="password" autocomplete="current-password" />
        <x-accept name="remember" :required="false">Mantener la sesión en este equipo</x-accept>
        <button class="btn btn-primary w-full">Ingresar</button>
        <div class="flex flex-wrap justify-between gap-3 text-sm">
            <a class="text-brand underline" href="{{ route('password.request') }}">Olvidé mi clave</a>
            <a class="text-brand underline" href="{{ route('register') }}">Crear cuenta</a>
        </div>
    </form>
    <p class="mt-4 text-sm text-slate-care">¿Eres docente o administrador? <a class="text-brand underline" href="{{ route('filament.admin.auth.login') }}">Ingresa por el panel</a>.</p>
</x-page>
