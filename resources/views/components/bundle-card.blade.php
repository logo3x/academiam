@props(['bundle'])
@php($savings = $bundle->courses->sum('price') - $bundle->price)
<article class="flex flex-wrap items-center justify-between gap-6 rounded-lg border border-line bg-surface p-5 lift sm:p-6">
    <div class="min-w-0 flex-1 basis-80">
        <h3 class="text-lg font-semibold"><a href="{{ route('bundles.show', $bundle) }}" class="hover:text-link hover:underline">{{ $bundle->title }}</a></h3>
        <ul class="mt-2 space-y-1 text-sm">
            @foreach ($bundle->courses as $course)
                <li class="flex gap-2"><x-heroicon-m-check class="mt-0.5 size-4 shrink-0 text-positive" aria-hidden="true" />{{ $course->title }} ({{ $course->hours }} horas)</li>
            @endforeach
        </ul>
        @if ($bundle->ends_at)
            <p class="mt-2 text-sm text-slate-care">Disponible hasta el {{ $bundle->ends_at->translatedFormat('j \d\e F \d\e Y') }}</p>
        @endif
    </div>
    <div class="flex flex-wrap items-center gap-5">
        <div>
            <p class="text-2xl font-bold">{{ App\Support\Money::format($bundle->price) }}</p>
            @if ($savings > 0)
                <p class="text-sm font-semibold text-positive">Ahorras {{ App\Support\Money::format($savings) }}</p>
            @endif
        </div>
        <a href="{{ route('bundles.show', $bundle) }}" class="btn btn-primary" aria-label="Ver el paquete {{ $bundle->title }}">Ver paquete</a>
    </div>
</article>
