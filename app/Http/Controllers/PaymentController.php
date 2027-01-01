<?php

namespace App\Http\Controllers;

use App\Services\WompiGateway;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private WompiGateway $wompi) {}

    public function webhook(Request $request): JsonResponse
    {
        $event = $request->json()->all();

        if (! $this->wompi->hasValidSignature($event)) {
            return response()->json(['message' => 'Firma inválida.'], 403);
        }

        if (($event['event'] ?? null) === 'transaction.updated') {
            return $this->confirmWithGateway((string) $event['data']['transaction']['id']);
        }

        return response()->json(['received' => true]);
    }

    /**
     * La firma no cubre la referencia de la orden, así que el aviso solo indica qué transacción consultar.
     * Si Wompi no responde se devuelve un error para que repita el aviso.
     */
    private function confirmWithGateway(string $transactionId): JsonResponse
    {
        try {
            $transaction = $this->wompi->findTransaction($transactionId);
        } catch (ConnectionException $exception) {
            report($exception);
            $transaction = null;
        }

        if (! $transaction) {
            return response()->json(['message' => 'No se pudo confirmar la transacción.'], 503);
        }

        $this->wompi->applyTransaction($transaction);

        return response()->json(['received' => true]);
    }

    /** El estado se consulta a Wompi: los parámetros del navegador no se toman como prueba de pago. */
    public function handleReturn(Request $request): RedirectResponse
    {
        $transactionId = $request->string('id')->limit(100, '');
        $payment = null;

        if ($transactionId->isNotEmpty()) {
            try {
                $transaction = $this->wompi->findTransaction($transactionId);
                $payment = $transaction ? $this->wompi->applyTransaction($transaction) : null;
            } catch (ConnectionException $exception) {
                report($exception);
            }
        }

        return $payment
            ? redirect()->route('orders.show', $payment->order)
            : redirect()->route('orders.index')->with('status', 'Estamos confirmando tu pago. Te avisaremos por correo.');
    }
}
