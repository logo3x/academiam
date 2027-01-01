<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Requests\CheckoutRequest;
use App\Models\Bundle;
use App\Models\Course;
use App\Services\CheckoutService;
use App\Services\WompiGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(private CheckoutService $checkout, private WompiGateway $wompi) {}

    public function create(Request $request, string $type, string $slug): View
    {
        $product = $this->findProduct($type, $slug);
        $quantity = $request->query('purchase_for') === 'company'
            ? max(1, min(config('academia.max_seats_per_order'), $request->integer('quantity', 1)))
            : 1;
        $purchaseFor = in_array($request->query('purchase_for'), ['other', 'company'], true) ? $request->query('purchase_for') : 'self';
        $couponError = null;

        try {
            $quote = $this->checkout->quote($product, $quantity, $request->string('coupon'));
        } catch (ValidationException $exception) {
            $quote = $this->checkout->quote($product, $quantity);
            $couponError = $exception->getMessage();
        }

        return view('checkout.create', [
            'type' => $type,
            'product' => $product,
            'courses' => $product instanceof Bundle ? $product->courses : collect([$product]),
            'quote' => $quote,
            'purchaseFor' => $purchaseFor,
            'couponError' => $couponError,
            'onlineEnabled' => $this->wompi->isConfigured(),
            'user' => $request->user(),
        ]);
    }

    public function store(CheckoutRequest $request, string $type, string $slug): RedirectResponse
    {
        if ($request->input('payment_method') === PaymentMethod::Online->value && ! $this->wompi->isConfigured()) {
            throw ValidationException::withMessages(['payment_method' => 'El pago en línea no está disponible. Usa la transferencia.']);
        }

        $order = $this->checkout->createOrder(
            $request->user(),
            $this->findProduct($type, $slug),
            $request->validated(),
            $request->ip(),
        );

        if ($order->payment_method === PaymentMethod::Online && $order->status === OrderStatus::Pending) {
            return redirect()->away($this->wompi->checkoutUrl($order));
        }

        return redirect()->route('orders.show', $order);
    }

    private function findProduct(string $type, string $slug): Course|Bundle
    {
        if ($type === 'paquete') {
            $bundle = Bundle::query()->with('courses')->where('slug', $slug)->firstOrFail();
            abort_unless($bundle->isAvailable(), 404);

            return $bundle;
        }

        return Course::query()->published()->whereNotNull('price')->where('slug', $slug)->firstOrFail();
    }
}
