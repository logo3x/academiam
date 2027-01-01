<?php

namespace App\Console\Commands;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\WompiGateway;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;

#[Signature('academia:reconcile-payments')]
#[Description('Consulta en Wompi los pagos pendientes, por si se perdió una notificación')]
class ReconcilePayments extends Command
{
    public function handle(WompiGateway $wompi): int
    {
        if (! $wompi->isConfigured() || blank(config('services.wompi.private_key'))) {
            $this->warn('Wompi no está configurado.');

            return self::SUCCESS;
        }

        $payments = Payment::query()
            ->where('provider', 'wompi')
            ->where('status', PaymentStatus::Pending)
            ->whereBetween('created_at', [now()->subDays(7), now()->subMinutes(5)])
            ->latest('id')
            ->limit(50)
            ->get();

        foreach ($payments as $payment) {
            try {
                foreach ($wompi->findTransactionsByReference($payment->reference) as $transaction) {
                    $wompi->applyTransaction($transaction);
                }
            } catch (ConnectionException $exception) {
                report($exception);

                return self::FAILURE;
            }
        }

        $this->info("Pagos consultados: {$payments->count()}");

        return self::SUCCESS;
    }
}
