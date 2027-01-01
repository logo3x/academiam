<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class WompiGateway
{
    public function __construct(private OrderFulfillment $fulfillment) {}

    public function isConfigured(): bool
    {
        return filled(config('services.wompi.public_key'))
            && filled(config('services.wompi.integrity_secret'))
            && filled(config('services.wompi.events_secret'));
    }

    /** Dirección del Web Checkout de Wompi, firmada para que nadie altere el valor. */
    public function checkoutUrl(Order $order): string
    {
        $payment = $order->payments()
            ->where('provider', 'wompi')
            ->where('status', PaymentStatus::Pending)
            ->whereNull('transaction_id')
            ->firstOr(fn (): Payment => $order->payments()->create([
                'reference' => 'CMX-'.$order->number.'-'.Str::upper(Str::random(8)),
                'provider' => 'wompi',
                'status' => PaymentStatus::Pending,
                'amount' => $order->total,
            ]));

        $amountInCents = $payment->amount * 100;

        return config('services.wompi.checkout_url').'?'.http_build_query([
            'public-key' => config('services.wompi.public_key'),
            'currency' => 'COP',
            'amount-in-cents' => $amountInCents,
            'reference' => $payment->reference,
            'signature:integrity' => hash('sha256', $payment->reference.$amountInCents.'COP'.config('services.wompi.integrity_secret')),
            'redirect-url' => route('payments.return'),
            'customer-data:email' => $order->buyer_email,
            'customer-data:full-name' => $order->buyer_name,
        ]);
    }

    /** @param array<string, mixed> $event */
    public function hasValidSignature(array $event): bool
    {
        $secret = config('services.wompi.events_secret');
        $properties = data_get($event, 'signature.properties');
        $checksum = data_get($event, 'signature.checksum');
        $timestamp = data_get($event, 'timestamp');

        if (blank($secret) || ! is_array($properties) || ! is_string($checksum) || ! is_scalar($timestamp)) {
            return false;
        }

        /*
         * La firma solo protege los campos que enumera. Se exige que cubra los que
         * deciden la aprobación, para no confiar en un valor sin firmar.
         */
        if (array_diff(['transaction.id', 'transaction.status', 'transaction.amount_in_cents'], $properties) !== []) {
            return false;
        }

        $values = '';

        foreach ($properties as $property) {
            $value = is_string($property) ? data_get($event, "data.{$property}") : null;

            if (! is_scalar($value)) {
                return false;
            }

            $values .= $value;
        }

        return hash_equals(hash('sha256', $values.$timestamp.$secret), Str::lower($checksum));
    }

    /** @return array<string, mixed>|null */
    public function findTransaction(string $transactionId): ?array
    {
        $response = $this->http()->get('/transactions/'.rawurlencode($transactionId));

        return $response->successful() ? $response->json('data') : null;
    }

    /** @return list<array<string, mixed>> */
    public function findTransactionsByReference(string $reference): array
    {
        $response = $this->http()
            ->withToken((string) config('services.wompi.private_key'))
            ->get('/transactions', ['reference' => $reference]);

        return $response->successful() ? array_values($response->json('data') ?? []) : [];
    }

    /**
     * Aplica el estado que informa Wompi. Es idempotente y tolera eventos repetidos o en desorden.
     *
     * @param  array<string, mixed>  $transaction
     */
    public function applyTransaction(array $transaction): ?Payment
    {
        return DB::transaction(function () use ($transaction): ?Payment {
            $payment = Payment::query()
                ->where('provider', 'wompi')
                ->where('reference', (string) ($transaction['reference'] ?? ''))
                ->lockForUpdate()
                ->first();

            $status = match ($transaction['status'] ?? null) {
                'APPROVED' => PaymentStatus::Approved,
                'DECLINED' => PaymentStatus::Declined,
                'VOIDED' => PaymentStatus::Voided,
                'ERROR' => PaymentStatus::Failed,
                'PENDING' => PaymentStatus::Pending,
                default => null,
            };

            if (! $payment || ! $status || blank($transaction['id'] ?? null)) {
                return null;
            }

            if ($payment->status === PaymentStatus::Approved) {
                $this->handleEventAfterApproval($payment, $transaction['id'], $status);

                return $payment;
            }

            if ($payment->status === PaymentStatus::Voided || ($status === PaymentStatus::Pending && $payment->transaction_id === $transaction['id'] && $payment->status !== PaymentStatus::Pending)) {
                return $payment;
            }

            $receivedAmount = intdiv((int) ($transaction['amount_in_cents'] ?? 0), 100);

            $payment->fill([
                'transaction_id' => $transaction['id'],
                'method' => $transaction['payment_method_type'] ?? $payment->method,
                'status' => $status,
            ]);

            if ($status === PaymentStatus::Approved) {
                $payment->fill([
                    'received_amount' => $receivedAmount,
                    'fee' => $this->estimateFee($receivedAmount),
                    'approved_at' => now(),
                ]);

                $matches = (int) $transaction['amount_in_cents'] === $payment->amount * 100
                    && ($transaction['currency'] ?? 'COP') === 'COP';

                if (! $matches) {
                    $payment->issue = 'El valor o la moneda no coincide con la orden. No se activó el acceso.';
                    Log::warning('Pago de Wompi con valor distinto', ['reference' => $payment->reference]);
                }

                $payment->save();

                if ($matches) {
                    $this->approveOrder($payment);
                }

                return $payment;
            }

            $payment->save();

            return $payment;
        });
    }

    public function estimateFee(int $amount): int
    {
        $fee = config('academia.gateway_fee');

        return (int) round(($amount * $fee['percent'] / 100 + $fee['fixed']) * (1 + $fee['vat'] / 100));
    }

    private function approveOrder(Payment $payment): void
    {
        $alreadyPaid = $payment->order()->whereNotNull('paid_at')->exists();

        if ($alreadyPaid) {
            $payment->update(['issue' => 'La orden ya estaba pagada. Revisar posible pago duplicado.']);

            return;
        }

        $this->fulfillment->markAsPaid($payment->order);
    }

    private function handleEventAfterApproval(Payment $payment, string $transactionId, PaymentStatus $status): void
    {
        if ($payment->transaction_id === $transactionId && $status === PaymentStatus::Voided) {
            $payment->update([
                'status' => PaymentStatus::Voided,
                'issue' => 'Wompi anuló un pago aprobado. Revisar el acceso y registrar la devolución.',
            ]);
        }

        if ($payment->transaction_id !== $transactionId && $status === PaymentStatus::Approved) {
            $payment->update(['issue' => "Segundo pago aprobado con la misma referencia ({$transactionId})."]);
        }
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(config('services.wompi.base_url'))
            ->acceptJson()
            ->connectTimeout(3)
            ->timeout(8)
            ->retry(2, 300, fn (Throwable $exception): bool => $exception instanceof ConnectionException, throw: false);
    }
}
