@props(['title' => null, 'description' => null])
@php
    $companyName = App\Models\Setting::read('company_name');
    $links = auth()->check() && ! auth()->user()->isStaff()
        ? ['Cursos' => route('courses.index'), 'Mis cursos' => route('classroom.index'), 'Mis compras' => route('orders.index'), 'Mis constancias' => route('certificates.index')]
        : ['Cursos' => route('courses.index'), 'Empresas' => route('companies'), 'Servicios' => route('services.index'), 'Verificar constancia' => route('certificates.search')];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? "{$title} | " : '' }}Academia {{ $companyName }}</title>
    <meta name="description" content="{{ $description ?? App\Models\Setting::read('hero_text') }}">
    <link rel="icon" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <a href="#contenido" class="sr-only focus:not-sr-only focus:absolute focus:z-10 focus:bg-white focus:p-3">Ir al contenido</a>

    <header class="border-b border-line bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 px-4 py-3">
            <a href="{{ route('home') }}" class="flex items-center gap-3 font-semibold">
                <img src="{{ asset('images/logo.png') }}" alt="{{ $companyName }}" width="48" height="49">
                <span>Academia</span>
            </a>

            <button type="button" class="btn btn-secondary md:hidden" data-menu-toggle aria-controls="menu" aria-expanded="false">Menú</button>

            <nav id="menu" aria-label="Principal" class="hidden w-full flex-col gap-1 [&:not(.hidden)]:flex pt-3 text-sm md:flex md:w-auto md:flex-row md:items-center md:gap-6 md:pt-0">
                @foreach ($links as $label => $url)
                    <a href="{{ $url }}" class="py-2 hover:text-brand" @if (url()->current() === $url) aria-current="page" @endif>{{ $label }}</a>
                @endforeach

                @auth
                    @if (auth()->user()->isStaff())
                        <a href="{{ url('/admin') }}" class="btn btn-primary">Panel</a>
                    @else
                        <a href="{{ route('account.edit') }}" class="py-2 hover:text-brand">{{ Str::words(auth()->user()->name, 2, '') }}</a>
                    @endif
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="py-2 hover:text-brand">Salir</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-primary">Ingresar</a>
                @endauth
            </nav>
        </div>
    </header>

    <main id="contenido" class="flex-1">
        @if (session('status') || $errors->has('order') || $errors->has('exam') || $errors->has('withdrawal'))
            <div class="mx-auto max-w-6xl px-4 pt-4">
                @if (session('status'))
                    <p role="status" class="rounded-md bg-green-100 p-4 text-green-900">{{ session('status') }}</p>
                @endif
                @foreach (['order', 'exam', 'withdrawal'] as $key)
                    @error($key)
                        <p role="alert" class="rounded-md bg-red-100 p-4 text-red-900">{{ $message }}</p>
                    @enderror
                @endforeach
            </div>
        @endif

        {{ $slot }}
    </main>

    <footer class="mt-12 bg-navy text-sm text-white">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:grid-cols-3">
            <div>
                <p class="font-semibold">{{ $companyName }}</p>
                <p>NIT {{ App\Models\Setting::read('company_tax_id') }}</p>
                @foreach (['contact_address', 'contact_phone', 'contact_email', 'contact_hours'] as $key)
                    @if ($value = App\Models\Setting::read($key))
                        <p>{{ $value }}</p>
                    @endif
                @endforeach
            </div>
            <ul class="space-y-2">
                <li><a class="hover:underline" href="{{ route('pages.show', 'empresa') }}">Quiénes somos</a></li>
                <li><a class="hover:underline" href="{{ route('services.index') }}">Servicios</a></li>
                <li><a class="hover:underline" href="{{ route('faqs') }}">Preguntas frecuentes</a></li>
                <li><a class="hover:underline" href="{{ route('contact') }}">Contacto</a></li>
                <li><a class="hover:underline" href="{{ route('quote') }}">Solicitar cotización</a></li>
            </ul>
            <ul class="space-y-2">
                <li><a class="hover:underline" href="{{ route('pqr') }}">PQR y datos personales</a></li>
                <li><a class="hover:underline" href="{{ route('pages.show', 'terminos') }}">Términos y condiciones</a></li>
                <li><a class="hover:underline" href="{{ route('pages.show', 'privacidad') }}">Tratamiento de datos</a></li>
                <li><a class="hover:underline" href="{{ route('pages.show', 'retracto') }}">Derecho de retracto</a></li>
                <li><a class="hover:underline" href="https://www.sic.gov.co" rel="noopener">Superintendencia de Industria y Comercio</a></li>
            </ul>
        </div>
        <p class="mx-auto max-w-6xl border-t border-white/20 px-4 py-4">Educación informal. Los cursos dan lugar a constancia de asistencia y no conducen a título.</p>
    </footer>
</body>
</html>
