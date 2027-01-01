<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Enums\RequestType;
use App\Models\CustomerRequest;
use App\Models\Order;
use App\Models\User;
use App\Notifications\RequestAnswered;
use App\Notifications\RequestReceived;
use App\Support\ColombianCalendar;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class CustomerRequestService
{
    /** @param array<string, mixed> $data */
    public function register(RequestType $type, array $data, ?User $user = null): CustomerRequest
    {
        return DB::transaction(function () use ($type, $data, $user): CustomerRequest {
            $request = CustomerRequest::query()->create([
                ...$data,
                'type' => $type,
                'status' => RequestStatus::Open,
                'user_id' => $user?->id,
                'due_on' => $this->dueDate($type),
            ]);

            $request->update(['number' => sprintf('RAD-%s-%05d', now()->year, $request->id)]);

            Notification::route('mail', [$request->email => $request->name])->notify(new RequestReceived($request));

            return $request;
        });
    }

    /** El retracto se radica con plazo de 15 días calendario para devolver el dinero. */
    public function registerWithdrawal(Order $order, ?string $message): CustomerRequest
    {
        return DB::transaction(function () use ($order, $message): CustomerRequest {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->canRequestWithdrawal()) {
                throw ValidationException::withMessages(['withdrawal' => 'El plazo para el retracto terminó o ya existe una solicitud.']);
            }

            return $this->register(RequestType::Withdrawal, [
                'order_id' => $order->id,
                'name' => $order->buyer_name,
                'email' => $order->buyer_email,
                'phone' => $order->buyer_phone,
                'subject' => "Retracto de la compra {$order->number}",
                'message' => $message ?: 'El comprador solicita el retracto y la devolución del dinero.',
            ], $order->user);
        });
    }

    public function answer(CustomerRequest $request, User $responder, string $response): void
    {
        $request->update([
            'response' => $response,
            'status' => RequestStatus::Answered,
            'answered_by' => $responder->id,
            'answered_at' => now(),
        ]);

        Notification::route('mail', [$request->email => $request->name])->notify(new RequestAnswered($request));
    }

    private function dueDate(RequestType $type): ?CarbonInterface
    {
        if ($type === RequestType::Withdrawal) {
            return today()->addDays(config('academia.refund_calendar_days'));
        }

        $days = config("academia.response_business_days.{$type->value}");

        return $days ? ColombianCalendar::addBusinessDays(now(), $days) : null;
    }
}
