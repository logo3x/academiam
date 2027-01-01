<x-layout title="Cursos">
    <section class="bg-navy text-white">
        <form action="{{ route('courses.index') }}" role="search" class="mx-auto max-w-6xl px-4 py-8">
            <h1 class="text-2xl font-bold sm:text-3xl">Cursos virtuales</h1>
            <div class="mt-5 grid gap-3 text-navy sm:grid-cols-[2fr_1fr_1fr_auto]">
                <div>
                    <label for="buscar" class="text-sm text-white">Buscar</label>
                    <input id="buscar" name="buscar" type="search" value="{{ $search }}" class="input" placeholder="Por ejemplo: SST">
                </div>
                <div>
                    <label for="duracion" class="text-sm text-white">Duración</label>
                    <select id="duracion" name="duracion" class="input">
                        <option value="">Cualquiera</option>
                        @foreach (['corto' => 'Hasta 20 horas', 'medio' => '21 a 60 horas', 'largo' => 'Más de 60 horas'] as $key => $label)
                            <option value="{{ $key }}" @selected(request('duracion') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="orden" class="text-sm text-white">Ordenar por</label>
                    <select id="orden" name="orden" class="input">
                        @foreach (['recientes' => 'Más recientes', 'precio-menor' => 'Menor precio', 'precio-mayor' => 'Mayor precio'] as $key => $label)
                            <option value="{{ $key }}" @selected(request('orden') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-primary self-end">Buscar</button>
            </div>
            @if ($activeCategory !== '')
                <input type="hidden" name="categoria" value="{{ $activeCategory }}">
            @endif
        </form>
    </section>

    <div class="mx-auto max-w-6xl px-4 py-8">
        <nav aria-label="Categorías" class="flex flex-wrap gap-2 text-sm">
            @php($pill = 'rounded-full border px-4 py-2')
            <a href="{{ route('courses.index', request()->except(['categoria', 'page'])) }}" @class([$pill, 'border-navy bg-navy text-white' => $activeCategory === '', 'border-line hover:bg-sky-care' => $activeCategory !== ''])>Todos</a>
            @foreach ($categories as $category)
                <a href="{{ route('courses.index', ['categoria' => $category->slug] + request()->except(['categoria', 'page'])) }}" @class([$pill, 'border-navy bg-navy text-white' => $activeCategory === $category->slug, 'border-line hover:bg-sky-care' => $activeCategory !== $category->slug])>{{ $category->name }}</a>
            @endforeach
        </nav>

        <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($courses as $course)
                <x-course-card :$course />
            @empty
                <p class="sm:col-span-2">No encontramos cursos con esa búsqueda. <a class="text-brand underline" href="{{ route('courses.index') }}">Ver todos los cursos</a>.</p>
            @endforelse
        </div>

        <div class="mt-8">{{ $courses->links() }}</div>

        @if ($bundles->isNotEmpty() && $search === '' && $activeCategory === '')
            <h2 class="mt-12 text-2xl font-bold">Paquetes de cursos</h2>
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($bundles as $bundle)
                    <x-bundle-card :$bundle />
                @endforeach
            </div>
        @endif
    </div>
</x-layout>
