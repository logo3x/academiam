<x-layout>
    <section class="relative overflow-hidden bg-ink text-white">
        <div class="hero-glow" aria-hidden="true"></div>
        <div class="relative mx-auto grid max-w-6xl items-center gap-12 px-4 py-12 md:grid-cols-[1.2fr_1fr] md:py-16">
            <div>
                <h1 class="enter text-4xl font-bold sm:text-5xl">{{ App\Models\Setting::read('hero_title') }}</h1>
                <p class="enter mt-5 max-w-lg text-lg text-white/85" style="--i: 1">{{ App\Models\Setting::read('hero_text') }}</p>
                <form action="{{ route('courses.index') }}" role="search" class="enter mt-8 flex max-w-lg gap-2" style="--i: 2">
                    <label for="buscar" class="sr-only">Buscar curso</label>
                    <input id="buscar" name="buscar" type="search" maxlength="100" class="input mt-0" placeholder="¿Qué necesitas aprender?">
                    <button class="btn btn-light">Buscar</button>
                </form>
                @if ($categories->isNotEmpty())
                    <ul class="enter mt-4 flex flex-wrap gap-x-5 text-sm" style="--i: 3">
                        @foreach ($categories as $category)
                            <li><a class="inline-block py-2.5 underline decoration-white/50 underline-offset-4 transition-colors hover:decoration-white" href="{{ route('courses.index', ['categoria' => $category->slug]) }}">{{ $category->name }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <x-sample-certificate :course="$courses->first()" class="enter-card mx-auto w-full max-w-sm" />
        </div>
    </section>

    @if ($courses->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 pt-14">
            <div class="flex flex-wrap items-end justify-between gap-3" data-reveal>
                <h2 class="text-3xl font-bold">Cursos recientes</h2>
                <a href="{{ route('courses.index') }}" class="link">Ver todos los cursos</a>
            </div>
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-reveal-children>
                @foreach ($courses as $course)
                    <x-course-card :$course />
                @endforeach
            </div>
        </section>
    @endif

    @if ($bundles->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 pt-14">
            <h2 class="text-3xl font-bold" data-reveal>Paquetes de cursos</h2>
            <div class="mt-6 space-y-4" data-reveal-children>
                @foreach ($bundles as $bundle)
                    <x-bundle-card :$bundle />
                @endforeach
            </div>
        </section>
    @endif

    <section class="mx-auto max-w-6xl px-4 pt-14">
        <h2 class="text-3xl font-bold" data-reveal>De la compra a la constancia</h2>
        <ol class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-4" data-reveal-children>
            @foreach ([
                'Compra' => 'Para ti, para otra persona o para tu equipo.',
                'Estudia' => 'Las lecciones guardan tu avance en cualquier equipo.',
                'Presenta la evaluación' => 'Se habilita al terminar las lecciones.',
                'Descarga la constancia' => 'Con folio y código QR para verificarla.',
            ] as $step => $detail)
                <li class="draw-line">
                    <p class="text-5xl font-bold text-line" aria-hidden="true">{{ $loop->iteration }}</p>
                    <h3 class="mt-1 text-lg font-semibold"><span class="sr-only">{{ $loop->iteration }}. </span>{{ $step }}</h3>
                    <p class="mt-1 text-slate-care">{{ $detail }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="mt-16 bg-sky-care">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-6 px-4 py-12" data-reveal-children>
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
            <h2 class="text-3xl font-bold" data-reveal>Líneas de servicio</h2>
            <ul class="mt-6 grid gap-x-10 sm:grid-cols-2" data-reveal-children>
                @foreach ($services as $service)
                    <li class="border-b border-line"><a class="group flex items-center justify-between gap-3 py-3.5 font-medium transition-colors hover:text-link" href="{{ route('services.show', $service) }}">{{ $service->name }}<x-heroicon-m-chevron-right class="nudge size-5 shrink-0 text-slate-care group-hover:text-link" aria-hidden="true" /></a></li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($faqs->isNotEmpty())
        <section class="mx-auto grid max-w-6xl gap-x-12 gap-y-4 px-4 pt-14 lg:grid-cols-[1fr_2fr]">
            <div data-reveal>
                <h2 class="text-3xl font-bold">Preguntas frecuentes</h2>
                <a href="{{ route('faqs') }}" class="link mt-3 inline-block">Ver todas las preguntas</a>
            </div>
            <div data-reveal-children>@include('site.faq-list')</div>
        </section>
    @endif
</x-layout>
