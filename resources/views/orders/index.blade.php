<x-page title="Mis compras" :index="false">
    @if ($orders->isEmpty())
        <x-empty :href="route('courses.index')" action="Ver cursos">Aún no tienes compras.</x-empty>
    @else
        <ul class="divide-y divide-line border-y border-line">
            @foreach ($orders as $order)
                <li class="relative flex flex-wrap items-center justify-between gap-3 px-2 py-4 transition-colors hover:bg-mist">
                    <div>
                        <a class="font-semibold after:absolute after:inset-0" href="{{ route('orders.show', $order) }}">{{ $order->description }}</a>
                        <p class="text-sm text-slate-care">Orden {{ $order->number }}, {{ $order->created_at->format('d/m/Y') }}</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <x-badge :status="$order->status" />
                        <p class="font-semibold">{{ App\Support\Money::format($order->total) }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</x-page>
