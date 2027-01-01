<x-layout>
    <section class="bg-navy text-white">
        <div class="mx-auto grid max-w-6xl items-center gap-8 px-4 py-14 md:grid-cols-2 md:py-20">
            <div>
                <h1 class="text-3xl font-bold text-balance sm:text-4xl">{{ App\Models\Setting::read('hero_title') }}</h1>
                <p class="mt-4 max-w-lg text-white/85">{{ App\Models\Setting::read('hero_text') }}</p>
            </div>
            <form action="{{ route('courses.index') }}" role="search" class="flex gap-2">
                <label for="buscar" class="sr-only">Buscar curso</label>
                <input id="buscar" name="buscar" type="search" class="input mt-0" placeholder="Buscar curso, por ejemplo: SST">
                <button class="btn btn-primary">Buscar</button>
            </form>
        </div>
    </section>

    @if ($courses->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 pt-12">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <h2 class="text-2xl font-bold">Cursos recientes</h2>
                <a href="{{ route('courses.index') }}" class="text-brand underline">Ver todos los cursos</a>
            </div>
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($courses as $course)
                    <x-course-card :$course />
                @endforeach
            </div>
        </section>
    @endif

    @if ($bundles->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 pt-12">
            <h2 class="text-2xl font-bold">Paquetes de cursos</h2>
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($bundles as $bundle)
                    <x-bundle-card :$bundle />
                @endforeach
            </div>
        </section>
    @endif

    <section class="mt-14 bg-sky-care">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-6 px-4 py-10">
            <div class="max-w-xl">
                <h2 class="text-2xl font-bold">Capacita a tu equipo</h2>
                <p class="mt-2">Compra cupos para tu institución, envíanos la lista de participantes y consulta su avance con nosotros.</p>
            </div>
            <a href="{{ route('companies') }}" class="btn btn-primary">Cupos para empresas</a>
        </div>
    </section>

    @if ($services->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 pt-12">
            <h2 class="text-2xl font-bold">Líneas de servicio</h2>
            <ul class="mt-6 grid gap-x-8 gap-y-3 sm:grid-cols-2">
                @foreach ($services as $service)
                    <li class="border-b border-line pb-3"><a class="font-medium hover:text-brand hover:underline" href="{{ route('services.show', $service) }}">{{ $service->name }}</a></li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($faqs->isNotEmpty())
        <section class="mx-auto max-w-3xl px-4 pt-12">
            <h2 class="text-2xl font-bold">Preguntas frecuentes</h2>
            <div class="mt-4">@include('site.faq-list')</div>
            <a href="{{ route('faqs') }}" class="mt-4 inline-block text-brand underline">Ver todas las preguntas</a>
        </section>
    @endif
</x-layout>
