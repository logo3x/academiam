<x-page title="Líneas de servicio" intro="Conoce lo que hacemos y solicita una cotización.">
    <div class="grid gap-6 sm:grid-cols-2" data-reveal-children>
        @forelse ($services as $service)
            <article class="card">
                <h2 class="font-semibold"><a class="hover:text-brand hover:underline" href="{{ route('services.show', $service) }}">{{ $service->name }}</a></h2>
                <p class="mt-2 text-slate-care">{{ $service->summary }}</p>
            </article>
        @empty
            <p>Pronto publicaremos nuestros servicios.</p>
        @endforelse
    </div>
</x-page>
