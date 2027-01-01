<x-page :title="$bundle->title" :intro="$bundle->summary" width="max-w-3xl">
    <div class="card">
        <p class="text-3xl font-bold">{{ App\Support\Money::format($bundle->price) }}</p>
        @php($separately = $bundle->courses->sum('price'))
        @if ($separately > $bundle->price)
            <p class="text-slate-care">Por separado: {{ App\Support\Money::format($separately) }}</p>
        @endif
        @if ($bundle->ends_at)
            <p class="text-slate-care">Disponible hasta el {{ $bundle->ends_at->translatedFormat('j \d\e F \d\e Y') }}</p>
        @endif
        <a href="{{ route('checkout.create', ['paquete', $bundle->slug]) }}" class="btn btn-primary mt-4">Comprar paquete</a>
    </div>
    <h2 class="mt-8 text-xl font-semibold">Cursos incluidos</h2>
    <ul class="mt-3 divide-y divide-line border-y border-line">
        @foreach ($bundle->courses as $course)
            <li class="flex justify-between gap-4 py-3"><a class="text-brand underline" href="{{ route('courses.show', $course) }}">{{ $course->title }}</a><span class="shrink-0">{{ $course->hours }} horas</span></li>
        @endforeach
    </ul>
    <p class="mt-4 text-sm text-slate-care">Recibes una constancia por cada curso. Educación informal: no conduce a título.</p>
</x-page>
