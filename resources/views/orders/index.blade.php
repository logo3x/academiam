<x-page title="Mis compras">
    @if ($orders->isEmpty())
        <p>Aún no tienes compras. <a class="text-brand underline" href="{{ route('courses.index') }}">Ver cursos</a>.</p>
    @else
        <ul class="divide-y divide-line border-y border-line">
            @foreach ($orders as $order)
                <li class="flex flex-wrap items-center justify-between gap-3 py-4">
                    <div>
                        <a class="font-semibold text-brand underline" href="{{ route('orders.show', $order) }}">Orden {{ $order->number }}</a>
                        <p>{{ $order->description }}</p>
                        <p class="text-sm text-slate-care">{{ $order->created_at->format('d/m/Y') }}</p>
                    </div>
                    <div class="text-right">
                        <p class="font-semibold">{{ App\Support\Money::format($order->total) }}</p>
                        <x-badge :status="$order->status" />
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</x-page>
