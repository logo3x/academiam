@php
    use App\Enums\{OrderStatus, PaymentMethod};
    use App\Support\Money;
    $awaitsReceipt = $order->acceptsReceipt();
    $steps = $order->payment_method === PaymentMethod::Transfer
        ? ['Orden creada', 'Soporte enviado', 'Pago verificado', 'Acceso activo']
        : ['Orden creada', 'Pago confirmado', 'Acceso activo'];
    $currentStep = match ($order->status) {
        OrderStatus::Pending, OrderStatus::Rejected => 1,
        OrderStatus::UnderReview => 2,
        OrderStatus::Paid => count($steps),
        default => null,
    };
@endphp
<x-page :title="'Orden '.$order->number" width="max-w-3xl" :index="false">
    <div class="space-y-6">
        @if ($currentStep !== null)
            <x-steps :$steps :current="$currentStep" />
        @endif
        <div class="card">
            <x-badge :status="$order->status" />
            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                <div><dt class="text-sm text-slate-care">Compra</dt><dd>{{ $order->description }}</dd></div>
                <div><dt class="text-sm text-slate-care">Total</dt><dd class="text-xl font-bold">{{ Money::format($order->total) }}</dd></div>
                <div><dt class="text-sm text-slate-care">Comprador</dt><dd>{{ $order->company_name ? "{$order->company_name}, " : '' }}{{ $order->buyer_name }}</dd></div>
                @if ($order->student_name)
                    <div><dt class="text-sm text-slate-care">Estudiante</dt><dd>{{ $order->student_name }} ({{ $order->student_email }})</dd></div>
                @endif
                <div><dt class="text-sm text-slate-care">Medio de pago</dt><dd>{{ $order->payment_method->getLabel() }}</dd></div>
                <div><dt class="text-sm text-slate-care">Fecha</dt><dd>{{ $order->created_at->format('d/m/Y H:i') }}</dd></div>
                @if ($order->discount)
                    <div><dt class="text-sm text-slate-care">Descuento</dt><dd>{{ Money::format($order->discount) }}</dd></div>
                @endif
            </dl>

            @if ($order->status === OrderStatus::Paid && ! $order->isCompanyPurchase() && ! $order->student_email)
                <a href="{{ route('classroom.index') }}" class="btn btn-primary mt-6">Ir a mis cursos</a>
            @endif

            @if ($order->canBePaid() && $order->payment_method === PaymentMethod::Online)
                <p class="mt-4">El acceso se activa cuando la pasarela confirme el pago. Si ya pagaste, puede tardar unos minutos.</p>
                <form method="post" action="{{ route('orders.pay', $order) }}" class="mt-4">
                    @csrf
                    <button class="btn btn-primary">Pagar ahora</button>
                </form>
            @endif
        </div>

        @if ($order->status === OrderStatus::Rejected && $order->review_notes)
            <p role="alert" class="rounded-md bg-red-100 p-4 text-red-900">No pudimos verificar el pago: {{ $order->review_notes }}</p>
        @endif

        @if ($order->status === OrderStatus::Paid && $order->isCompanyPurchase())
            <div class="card">
                <h2 class="text-lg font-semibold">Cupos</h2>
                <ul class="mt-3 space-y-2">
                    @foreach ($order->seatPacks as $seatPack)
                        <li>{{ $seatPack->course->title }}: {{ $seatPack->availableSeats() }} de {{ $seatPack->seats }} disponibles</li>
                    @endforeach
                </ul>
                <p class="mt-3">Envíanos la lista de participantes con nombre, correo, tipo y número de documento. Nosotros los cargamos.</p>
            </div>
        @endif

        @if ($awaitsReceipt)
            <form method="post" action="{{ route('orders.receipt', $order) }}" enctype="multipart/form-data" class="card space-y-5">
                @csrf
                <h2 class="text-lg font-semibold">{{ $order->status === OrderStatus::UnderReview ? 'Soporte en verificación' : 'Haz la transferencia y adjunta el soporte' }}</h2>
                @if ($bankDetails = App\Models\Setting::read('bank_details'))
                    <p class="whitespace-pre-line rounded-md bg-sky-care p-4">{{ $bankDetails }}</p>
                @elseif ($order->status !== OrderStatus::UnderReview)
                    <p class="rounded-md bg-amber-100 p-4 text-amber-900">Escríbenos desde <a class="underline" href="{{ route('contact') }}">contacto</a> para recibir los datos de la cuenta.</p>
                @endif
                <x-field name="transfer_reference" label="Número de comprobante" :value="$order->transfer_reference" />
                <x-field name="receipt" label="Soporte" type="file" accept=".pdf,.jpg,.jpeg,.png" hint="PDF o imagen de hasta 5 MB." />
                <button class="btn btn-primary">{{ $order->status === OrderStatus::UnderReview ? 'Reemplazar soporte' : 'Enviar soporte' }}</button>
            </form>
        @endif

        @foreach ($order->customerRequests as $customerRequest)
            <p class="card">Solicitud {{ $customerRequest->number }}: {{ $customerRequest->subject }}. {{ $customerRequest->status->getLabel() }}@if ($customerRequest->due_on), con plazo hasta el {{ $customerRequest->due_on->format('d/m/Y') }}@endif.</p>
        @endforeach

        @if ($order->canRequestWithdrawal())
            <details class="card">
                <summary class="cursor-pointer font-semibold">Ejercer el derecho de retracto</summary>
                <form method="post" action="{{ route('orders.withdraw', $order) }}" class="mt-4 space-y-4" data-confirm="¿Confirmas que quieres retractarte de esta compra?">
                    @csrf
                    <p>Tienes plazo hasta el {{ $order->withdrawalDeadline()->translatedFormat('j \d\e F \d\e Y') }}. La devolución se hace en máximo {{ config('academia.refund_calendar_days') }} días calendario y el acceso al curso se cancela.</p>
                    <div>
                        <label for="message" class="text-sm font-medium">Datos para la devolución o comentarios <span class="font-normal text-slate-care">(opcional)</span></label>
                        <textarea id="message" name="message" rows="3" class="input" maxlength="2000">{{ old('message') }}</textarea>
                        <x-error name="message" />
                    </div>
                    <button class="btn btn-secondary">Radicar retracto</button>
                </form>
            </details>
        @endif
    </div>
</x-page>
