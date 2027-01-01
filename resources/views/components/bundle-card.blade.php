@props(['bundle'])
<article class="card flex flex-col">
    <h3 class="font-semibold"><a href="{{ route('bundles.show', $bundle) }}" class="hover:text-brand hover:underline">{{ $bundle->title }}</a></h3>
    <p class="mt-2 text-sm text-slate-care">{{ $bundle->courses->count() }} cursos, una constancia por cada uno</p>
    @if ($bundle->ends_at)
        <p class="mt-1 text-sm text-slate-care">Disponible hasta el {{ $bundle->ends_at->translatedFormat('j \d\e F \d\e Y') }}</p>
    @endif
    <div class="mt-auto flex items-center justify-between gap-3 pt-5">
        <p class="text-lg font-bold">{{ App\Support\Money::format($bundle->price) }}</p>
        <a href="{{ route('bundles.show', $bundle) }}" class="btn btn-primary" aria-label="Ver el paquete {{ $bundle->title }}">Ver paquete</a>
    </div>
</article>
