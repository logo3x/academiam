<x-layout title="Cursos">
    <section class="bg-ink text-white">
        <form action="{{ route('courses.index') }}" role="search" class="mx-auto max-w-6xl px-4 py-10">
            <h1 class="text-3xl font-bold">Cursos virtuales</h1>
            <div class="mt-5 grid gap-3 text-navy sm:grid-cols-[2fr_1fr_1fr_auto]">
                <div>
                    <label for="buscar" class="text-sm text-white">Buscar</label>
                    <input id="buscar" name="buscar" type="search" value="{{ $search }}" class="input" maxlength="100" placeholder="Por ejemplo: SST">
                </div>
                <div>
                    <label for="duracion" class="text-sm text-white">Duración</label>
                    <select id="duracion" name="duracion" class="input" data-autosubmit>
                        <option value="">Cualquiera</option>
                        @foreach (['corto' => 'Hasta 20 horas', 'medio' => '21 a 60 horas', 'largo' => 'Más de 60 horas'] as $key => $label)
                            <option value="{{ $key }}" @selected(request('duracion') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="orden" class="text-sm text-white">Ordenar por</label>
                    <select id="orden" name="orden" class="input" data-autosubmit>
                        @foreach (['recientes' => 'Más recientes', 'precio-menor' => 'Menor precio', 'precio-mayor' => 'Mayor precio'] as $key => $label)
                            <option value="{{ $key }}" @selected(request('orden') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-light self-end">Buscar</button>
            </div>
            @if ($activeCategory !== '')
                <input type="hidden" name="categoria" value="{{ $activeCategory }}">
            @endif
        </form>
    </section>

    <div class="mx-auto max-w-6xl px-4 py-8">
        <nav aria-label="Categorías" class="flex flex-wrap gap-2 text-sm">
            @php($pill = 'inline-flex min-h-11 items-center rounded-full border px-4 transition-colors')
            <a href="{{ route('courses.index', request()->except(['categoria', 'page'])) }}" @class([$pill, 'border-link bg-brand text-white' => $activeCategory === '', 'border-line hover:bg-sky-care' => $activeCategory !== ''])>Todos</a>
            @foreach ($categories as $category)
                <a href="{{ route('courses.index', ['categoria' => $category->slug] + request()->except(['categoria', 'page'])) }}" @class([$pill, 'border-link bg-brand text-white' => $activeCategory === $category->slug, 'border-line hover:bg-sky-care' => $activeCategory !== $category->slug])>{{ $category->name }}</a>
            @endforeach
        </nav>

        <p class="mt-6 text-sm text-slate-care">{{ $courses->total() === 1 ? '1 curso' : "{$courses->total()} cursos" }}@if ($hasFilters) con estos filtros. <a class="link" href="{{ route('courses.index') }}">Quitar filtros</a>@endif</p>

        @if ($courses->isEmpty())
            <x-empty class="mt-4" :href="route('quote')" action="Solicitar un curso">No encontramos cursos con esa búsqueda. Cuéntanos qué necesitas.</x-empty>
        @else
            <div class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-reveal-children>
                @foreach ($courses as $course)
                    <x-course-card :$course heading="h2" />
                @endforeach
            </div>
        @endif

        <div class="mt-8">{{ $courses->links() }}</div>

        @if ($bundles->isNotEmpty() && ! $hasFilters)
            <h2 class="mt-12 text-2xl font-bold">Paquetes de cursos</h2>
            <div class="mt-6 space-y-4">
                @foreach ($bundles as $bundle)
                    <x-bundle-card :$bundle />
                @endforeach
            </div>
        @endif
    </div>
</x-layout>
