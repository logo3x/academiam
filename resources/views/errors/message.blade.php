{{-- Sin consultas a la base de datos: también se muestra cuando ella es la que falla. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} | Academia</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}">
    <script src="{{ asset('js/theme.js') }}"></script>
    @vite('resources/css/app.css')
</head>
<body class="flex min-h-screen items-center">
    <main class="mx-auto w-full max-w-xl px-4 py-12">
        <img src="{{ asset('images/logo.png') }}" alt="CARE MEDIX" width="72" height="73" class="enter-pop rounded-full">
        <h1 class="enter mt-8 text-3xl font-bold" style="--i: 1">{{ $title }}</h1>
        <p class="enter mt-3 text-lg text-slate-care" style="--i: 2">{{ $detail }}</p>
        <div class="enter mt-8 flex flex-wrap gap-3" style="--i: 3">
            <a href="{{ url('/') }}" class="btn btn-primary">Ir al inicio</a>
            <a href="{{ url('/cursos') }}" class="btn btn-secondary">Ver cursos</a>
        </div>
    </main>
</body>
</html>
