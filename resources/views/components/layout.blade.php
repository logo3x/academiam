@props(['title' => null, 'description' => null, 'index' => true])
@php
    $companyName = App\Models\Setting::read('company_name');
    $user = auth()->user();
    $links = $user && ! $user->isStaff()
        ? ['Cursos' => 'courses.index', 'Mis cursos' => 'classroom.index', 'Mis compras' => 'orders.index', 'Mis constancias' => 'certificates.index']
        : ['Cursos' => 'courses.index', 'Empresas' => 'companies', 'Servicios' => 'services.index', 'Verificar constancia' => 'certificates.search'];
    $sections = [
        'courses.index' => ['courses.*', 'bundles.*'], 'classroom.index' => ['classroom.*', 'exam.*'], 'orders.index' => ['orders.*'],
        'certificates.index' => ['certificates.index'], 'companies' => ['companies'], 'services.index' => ['services.*'], 'certificates.search' => ['certificates.search', 'certificates.show'],
    ];
    $navLink = 'border-b-2 py-3 transition-colors duration-200 hover:border-link/40 hover:text-link md:py-2';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#152c49">
    <title>{{ $title ? "{$title} | " : '' }}Academia {{ $companyName }}</title>
    <meta name="description" content="{{ $description ?? App\Models\Setting::read('hero_text') }}">
    @unless ($index)
        <meta name="robots" content="noindex">
    @endunless
    <link rel="icon" href="{{ asset('images/logo.png') }}">
    <script src="{{ asset('js/theme.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <a href="#contenido" class="sr-only focus:not-sr-only focus:absolute focus:z-30 focus:bg-surface focus:p-3">Ir al contenido</a>

    <header data-header class="sticky top-0 z-20 flex min-h-16 items-center border-b border-line bg-surface/95 backdrop-blur-sm">
        <div class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-x-6 px-4 py-1.5">
            <a href="{{ route('home') }}" class="flex items-center gap-3 font-semibold">
                <img src="{{ asset('images/logo.png') }}" alt="{{ $companyName }}" width="48" height="49" class="rounded-full">
                <span>Academia</span>
            </a>

            <button type="button" class="btn btn-secondary md:hidden" data-menu-toggle aria-controls="menu" aria-expanded="false">Menú</button>

            <nav id="menu" aria-label="Principal" class="hidden w-full flex-col gap-1 pt-3 pb-2 text-sm md:flex md:w-auto md:flex-row md:items-center md:gap-6 md:py-0 [&:not(.hidden)]:flex">
                @foreach ($links as $label => $name)
                    @php($isCurrent = request()->routeIs(...$sections[$name]))
                    <a href="{{ route($name) }}" @class([$navLink, 'border-link font-semibold text-link' => $isCurrent, 'border-transparent' => ! $isCurrent]) @if ($isCurrent) aria-current="page" @endif>{{ $label }}</a>
                @endforeach

                @auth
                    @if ($user->isStaff())
                        <a href="{{ url('/admin') }}" class="btn btn-primary">Panel</a>
                    @else
                        <a href="{{ route('account.edit') }}" @class([$navLink, 'border-link font-semibold text-link' => request()->routeIs('account.*'), 'border-transparent' => ! request()->routeIs('account.*')])>{{ Str::words($user->name, 2, '') }}</a>
                    @endif
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="{{ $navLink }} border-transparent">Salir</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-primary">Ingresar</a>
                @endauth
                <button type="button" data-theme-toggle aria-pressed="false" class="flex min-h-11 items-center gap-2 rounded-md py-2 text-left transition-colors hover:text-link md:size-11 md:justify-center md:border md:border-line md:py-0 md:hover:bg-sky-care">
                    <x-heroicon-o-moon class="size-5 shrink-0 dark:hidden" aria-hidden="true" />
                    <x-heroicon-o-sun class="hidden size-5 shrink-0 dark:block" aria-hidden="true" />
                    <span class="md:sr-only">Modo oscuro</span>
                </button>
            </nav>
        </div>
    </header>

    <main id="contenido" class="flex-1">
        @if (session('status') || $errors->has('order') || $errors->has('exam') || $errors->has('withdrawal'))
            <div class="mx-auto max-w-6xl space-y-3 px-4 pt-4">
                @if (session('status'))
                    <p role="status" class="enter-drop rounded-md bg-approved-soft p-4 text-positive">{{ session('status') }}</p>
                @endif
                @foreach (['order', 'exam', 'withdrawal'] as $key)
                    @error($key)
                        <p role="alert" class="enter-drop rounded-md bg-red-100 p-4 text-red-900">{{ $message }}</p>
                    @enderror
                @endforeach
            </div>
        @endif

        {{ $slot }}
    </main>

    <p id="live-status" role="status" class="sr-only"></p>

    <dialog id="confirm-dialog" aria-labelledby="confirm-message" class="m-auto w-[min(28rem,calc(100%-2rem))] rounded-lg p-6 text-navy backdrop:bg-ink/60">
        <form method="dialog">
            <p id="confirm-message" data-confirm-message class="text-lg font-semibold"></p>
            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <button value="cancel" class="btn btn-secondary">Volver</button>
                <button value="accept" class="btn btn-primary">Confirmar</button>
            </div>
        </form>
    </dialog>

    <footer class="mt-16 bg-ink text-sm text-white">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:grid-cols-3" data-reveal-children>
            <div>
                <p class="font-semibold">{{ $companyName }}</p>
                <p>NIT {{ App\Models\Setting::read('company_tax_id') }}</p>
                @foreach (['contact_address', 'contact_phone', 'contact_email', 'contact_hours'] as $key)
                    @if ($value = App\Models\Setting::read($key))
                        <p>{{ $value }}</p>
                    @endif
                @endforeach
            </div>
            @foreach ([
                [[route('pages.show', 'empresa'), 'Quiénes somos'], [route('services.index'), 'Servicios'], [route('faqs'), 'Preguntas frecuentes'], [route('contact'), 'Contacto'], [route('quote'), 'Solicitar cotización'], [route('certificates.search'), 'Verificar constancia']],
                [[route('pqr'), 'PQR y datos personales'], [route('pages.show', 'terminos'), 'Términos y condiciones'], [route('pages.show', 'privacidad'), 'Tratamiento de datos'], [route('pages.show', 'retracto'), 'Derecho de retracto'], ['https://www.sic.gov.co', 'Superintendencia de Industria y Comercio']],
            ] as $column)
                <ul>
                    @foreach ($column as [$url, $label])
                        <li><a class="inline-block py-2.5 underline-offset-4 transition-colors hover:text-white hover:underline sm:py-1.5" href="{{ $url }}">{{ $label }}</a></li>
                    @endforeach
                </ul>
            @endforeach
        </div>
        <div class="mx-auto max-w-6xl px-4 pb-6">
            <p class="border-t border-white/20 pt-4 text-white/85">Educación informal. Los cursos dan lugar a constancia de asistencia y no conducen a título.</p>
        </div>
    </footer>
</body>
</html>
