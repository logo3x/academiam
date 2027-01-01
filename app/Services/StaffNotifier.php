<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Filament\Resources\CustomerRequests\CustomerRequestResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\CustomerRequest;
use App\Models\Order;
use App\Models\User;
use App\Notifications\StaffAlert;
use Illuminate\Support\Facades\Notification;

class StaffNotifier
{
    public function transferToVerify(Order $order): void
    {
        $this->send(
            "Transferencia por verificar: orden {$order->number}",
            "{$order->buyer_name} adjuntó un soporte de pago.",
            OrderResource::getUrl('view', ['record' => $order->id], panel: 'admin'),
        );
    }

    public function newRequest(CustomerRequest $request): void
    {
        $this->send(
            "{$request->type->getLabel()}: {$request->number}",
            "{$request->name} radicó: {$request->subject}",
            CustomerRequestResource::getUrl('view', ['record' => $request->id], panel: 'admin'),
        );
    }

    public function send(string $subject, string $detail, string $url): void
    {
        $admins = User::query()->where('role', UserRole::Admin)->where('is_active', true)->get();

        Notification::send($admins, new StaffAlert($subject, $detail, $url));
    }
}
