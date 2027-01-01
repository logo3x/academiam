<x-page title="Confirma tu correo" width="max-w-xl">
    <div class="card space-y-4">
        <p>Enviamos un enlace a <strong>{{ auth()->user()->email }}</strong>. Ábrelo para entrar a tus cursos y constancias.</p>
        <p class="text-sm text-slate-care">Revisa también la carpeta de correo no deseado. Mientras tanto puedes <a class="text-brand underline" href="{{ route('courses.index') }}">ver los cursos</a>.</p>
        <form method="post" action="{{ route('verification.send') }}">
            @csrf
            <button class="btn btn-primary">Enviar otro enlace</button>
        </form>
    </div>
</x-page>
