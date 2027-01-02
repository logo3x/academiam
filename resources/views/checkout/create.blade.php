@php
    use App\Support\Money;
    $options = ['self' => 'Para mí', 'other' => 'Para otra persona', 'company' => 'Para mi empresa'];
@endphp
<x-page title="Finalizar compra" :index="false">
    <div id="checkout-region" class="grid transition-opacity aria-busy:opacity-60 gap-8 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            <form action="{{ route('checkout.create', [$type, $product->slug]) }}" class="card" data-live="checkout-region">
                <fieldset>
                    <legend class="text-lg font-semibold">¿Para quién es la compra?</legend>
                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                        @foreach ($options as $value => $label)
                            <label class="choice">
                                <input type="radio" name="purchase_for" value="{{ $value }}" class="accent-brand" data-autosubmit @checked($purchaseFor === $value)>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="mt-5 flex flex-wrap items-end gap-3">
                    @if ($purchaseFor === 'company')
                        <div class="w-32">
                            <label for="cantidad" class="text-sm font-medium">Cupos</label>
                            <input id="cantidad" name="quantity" type="number" min="1" max="{{ config('academia.max_seats_per_order') }}" value="{{ $quote->quantity }}" class="input" data-autosubmit>
                        </div>
                    @endif
                    <div class="min-w-48 flex-1">
                        <label for="cupon" class="text-sm font-medium">Cupón <span class="font-normal text-slate-care">(opcional)</span></label>
                        <input id="cupon" name="coupon" value="{{ $quote->coupon?->code ?? request('coupon') }}" class="input uppercase" maxlength="40">
                    </div>
                    <button class="btn btn-secondary">Aplicar</button>
                </div>
                @if ($quote->coupon)
                    <p class="mt-2 text-sm font-medium text-positive">Cupón aplicado: ahorras {{ Money::format($quote->discount) }}.</p>
                @endif
                @if ($couponError)
                    <p role="alert" class="mt-2 text-sm text-red-700">{{ $couponError }}</p>
                @endif
                <x-error name="coupon" />
                <x-error name="purchase_for" />
                <x-error name="quantity" />
            </form>

            <form id="checkout" method="post" action="{{ route('checkout.store', [$type, $product->slug]) }}" class="space-y-6" data-keep>
                @csrf
                <input type="hidden" name="purchase_for" value="{{ $purchaseFor }}">
                <input type="hidden" name="coupon" value="{{ $quote->coupon?->code }}">
                @if ($purchaseFor === 'company')
                    <input type="hidden" name="quantity" value="{{ $quote->quantity }}">
                @endif

                <div class="card grid gap-5 sm:grid-cols-2">
                    <h2 class="text-lg font-semibold sm:col-span-2">Datos del comprador</h2>
                    @if ($purchaseFor === 'company')
                        <x-field name="company_name" label="Empresa" class="sm:col-span-2" autocomplete="organization" />
                    @endif
                    <x-field name="buyer_name" label="Nombre completo" :value="$user->name" class="sm:col-span-2" autocomplete="name" />
                    <x-document-type name="buyer_document_type" :value="$user->document_type" />
                    <x-field name="buyer_document_number" label="Número de documento" :value="$user->document_number" />
                    <x-field name="buyer_phone" label="Celular" type="tel" :value="$user->phone" autocomplete="tel" />
                    <div>
                        <p class="text-sm font-medium">Correo</p>
                        <p class="mt-3 break-all">{{ $user->email }}</p>
                    </div>
                </div>

                @if ($purchaseFor === 'other')
                    <div class="card grid gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <h2 class="text-lg font-semibold">Datos del estudiante</h2>
                            <p class="text-sm text-slate-care">La constancia saldrá a este nombre. Le enviaremos el acceso a su correo.</p>
                        </div>
                        <x-field name="student_name" label="Nombre completo" class="sm:col-span-2" autocomplete="off" />
                        <x-document-type name="student_document_type" />
                        <x-field name="student_document_number" label="Número de documento" />
                        <x-field name="student_email" label="Correo" type="email" class="sm:col-span-2" autocomplete="off" />
                    </div>
                @endif

                @if ($quote->total > 0)
                    <fieldset class="card">
                        <legend class="float-left mb-3 w-full text-lg font-semibold">Medio de pago</legend>
                        <div class="clear-both space-y-3">
                            @if ($onlineEnabled)
                                <label class="choice items-start">
                                    <input type="radio" name="payment_method" value="online" class="mt-1 accent-brand" @checked(old('payment_method', 'online') === 'online')>
                                    <span><strong class="block">Tarjeta, PSE y otros medios</strong><span class="text-sm">Pagas en el sitio seguro de Wompi. El acceso se activa al confirmarse el pago.</span></span>
                                </label>
                            @endif
                            <label class="choice items-start">
                                <input type="radio" name="payment_method" value="transfer" class="mt-1 accent-brand" @checked(! $onlineEnabled || old('payment_method') === 'transfer')>
                                <span><strong class="block">Transferencia</strong><span class="text-sm">Adjuntas el soporte y activamos el acceso al verificar el abono.</span></span>
                            </label>
                            <x-error name="payment_method" />
                        </div>
                    </fieldset>
                @else
                    <input type="hidden" name="payment_method" value="transfer">
                @endif
            </form>
        </div>

        <aside>
            <div class="card space-y-4 lg:sticky lg:top-24" data-live-summary="Total: {{ Money::format($quote->total) }}">
                <h2 class="text-lg font-semibold">Resumen</h2>
                <ul class="space-y-2">
                    @foreach ($courses as $course)
                        <li>{{ $course->title }} <span class="text-sm text-slate-care">({{ $course->hours }} horas, virtual)</span></li>
                    @endforeach
                </ul>
                <dl class="space-y-2 border-t border-line pt-4">
                    <div class="flex justify-between"><dt>Precio</dt><dd>{{ Money::format($quote->unitPrice) }}</dd></div>
                    @if ($quote->quantity > 1)
                        <div class="flex justify-between"><dt>Cupos</dt><dd>{{ $quote->quantity }}</dd></div>
                    @endif
                    @if ($quote->discount > 0)
                        <div class="flex justify-between text-positive"><dt>Descuento ({{ $quote->coupon->code }})</dt><dd>- {{ Money::format($quote->discount) }}</dd></div>
                    @endif
                    <div class="flex justify-between border-t border-line pt-3 text-2xl font-bold"><dt>Total</dt><dd>{{ Money::format($quote->total) }}</dd></div>
                </dl>
                <p class="text-sm text-slate-care">No hay cobros adicionales. Tienes {{ config('academia.withdrawal_business_days') }} días hábiles para ejercer el <a class="link" href="{{ route('pages.show', 'retracto') }}" target="_blank">derecho de retracto</a>.</p>
                <div>
                    <label class="flex min-h-11 items-start gap-3 py-2.5 text-sm">
                        <input type="checkbox" name="accept_terms" value="1" form="checkout" class="mt-1 size-4 shrink-0 accent-brand" required @error('accept_terms') aria-invalid="true" aria-describedby="accept_terms-error" @enderror>
                        <span>Acepto los <a class="link" href="{{ route('pages.show', 'terminos') }}" target="_blank">términos y condiciones</a> y el <a class="link" href="{{ route('pages.show', 'privacidad') }}" target="_blank">tratamiento de datos</a>.@if ($purchaseFor !== 'self') Tengo autorización para entregar los datos de los estudiantes.@endif</span>
                    </label>
                    <x-error name="accept_terms" />
                </div>
                <button form="checkout" class="btn btn-primary w-full">{{ $quote->total > 0 ? 'Continuar al pago' : 'Activar curso' }}</button>
            </div>
        </aside>
    </div>
</x-page>
