<x-layout>
    <section class="overflow-hidden bg-navy text-white">
        <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-12 md:grid-cols-[1.2fr_1fr] md:py-16">
            <div>
                <h1 class="text-4xl font-bold sm:text-5xl">{{ App\Models\Setting::read('hero_title') }}</h1>
                <p class="mt-5 max-w-lg text-lg text-white/85">{{ App\Models\Setting::read('hero_text') }}</p>
                <form action="{{ route('courses.index') }}" role="search" class="mt-8 flex max-w-lg gap-2">
                    <label for="buscar" class="sr-only">Buscar curso</label>
                    <input id="buscar" name="buscar" type="search" class="input mt-0" placeholder="¿Qué necesitas aprender?">
                    <button class="btn btn-light">Buscar</button>
                </form>
                @if ($categories->isNotEmpty())
                    <ul class="mt-4 flex flex-wrap gap-x-5 text-sm">
                        @foreach ($categories as $category)
                            <li><a class="inline-block py-1.5 underline decoration-white/50 underline-offset-4 hover:decoration-white" href="{{ route('courses.index', ['categoria' => $category->slug]) }}">{{ $category->name }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <x-sample-certificate :course="$courses->first()" class="mx-auto w-full max-w-sm" />
        </div>
    </section>

    @if ($courses->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 pt-14">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <h2 class="text-3xl font-bold">Cursos recientes</h2>
                <a href="{{ route('courses.index') }}" class="link">Ver todos los cursos</a>
            </div>
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($courses as $course)
                    <x-course-card :$course />
                @endforeach
            </div>
        </section>
    @endif

    @if ($bundles->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 pt-14">
            <h2 class="text-3xl font-bold">Paquetes de cursos</h2>
            <div class="mt-6 space-y-4">
                @foreach ($bundles as $bundle)
                    <x-bundle-card :$bundle />
                @endforeach
            </div>
        </section>
    @endif

    <section class="mx-auto max-w-6xl px-4 pt-14">
        <h2 class="text-3xl font-bold">De la compra a la constancia</h2>
        <ol class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                'Compra' => 'Para ti, para otra persona o para tu equipo.',
                'Estudia' => 'Las lecciones guardan tu avance en cualquier equipo.',
                'Presenta la evaluación' => 'Se habilita al terminar las lecciones.',
                'Descarga la constancia' => 'Con folio y código QR para verificarla.',
            ] as $step => $detail)
                <li class="border-t-4 border-brand pt-4">
                    <h3 class="text-lg font-semibold">{{ $loop->iteration }}. {{ $step }}</h3>
                    <p class="mt-1 text-slate-care">{{ $detail }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="mt-16 bg-sky-care">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-6 px-4 py-12">
            <div class="max-w-xl">
                <h2 class="text-3xl font-bold">Capacita a tu equipo</h2>
                <p class="mt-3">Compra cupos para tu institución, envíanos la lista de participantes y consulta su avance con nosotros.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('companies') }}" class="btn btn-primary">Cupos para empresas</a>
                <a href="{{ route('quote') }}" class="btn btn-secondary">Solicitar cotización</a>
            </div>
        </div>
    </section>

    @if ($services->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 pt-14">
            <h2 class="text-3xl font-bold">Líneas de servicio</h2>
            <ul class="mt-6 grid gap-x-10 sm:grid-cols-2">
                @foreach ($services as $service)
                    <li class="border-b border-line"><a class="flex items-center justify-between gap-3 py-3.5 font-medium transition-colors hover:text-brand" href="{{ route('services.show', $service) }}">{{ $service->name }}<x-heroicon-m-chevron-right class="size-5 shrink-0 text-slate-care" aria-hidden="true" /></a></li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($faqs->isNotEmpty())
        <section class="mx-auto grid max-w-6xl gap-x-12 gap-y-4 px-4 pt-14 lg:grid-cols-[1fr_2fr]">
            <div>
                <h2 class="text-3xl font-bold">Preguntas frecuentes</h2>
                <a href="{{ route('faqs') }}" class="link mt-3 inline-block">Ver todas las preguntas</a>
            </div>
            <div>@include('site.faq-list')</div>
        </section>
    @endif
</x-layout>
