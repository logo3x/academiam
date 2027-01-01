<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('academia:expire-orders')]
#[Description('Vence las órdenes sin pagar y libera sus cupones')]
class ExpireOrders extends Command
{
    public function handle(): int
    {
        $count = Order::query()
            ->whereIn('status', [OrderStatus::Pending, OrderStatus::Rejected])
            ->where('updated_at', '<', now()->subDays(config('academia.pending_order_days')))
            ->update(['status' => OrderStatus::Expired]);

        $this->info("Órdenes vencidas: {$count}");

        return self::SUCCESS;
    }
}
