<?php

namespace App\Console\Commands;

use App\Enums\RequestStatus;
use App\Filament\Resources\CustomerRequests\CustomerRequestResource;
use App\Models\CustomerRequest;
use App\Services\StaffNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('academia:deadline-alerts')]
#[Description('Avisa a los administradores de PQR y devoluciones por vencer')]
class SendDeadlineAlerts extends Command
{
    public function handle(StaffNotifier $staff): int
    {
        $requests = CustomerRequest::query()
            ->where('status', RequestStatus::Open)
            ->whereNotNull('due_on')
            ->where('due_on', '<=', today()->addDays(5))
            ->orderBy('due_on')
            ->get();

        if ($requests->isNotEmpty()) {
            $detail = $requests
                ->map(fn (CustomerRequest $request): string => "{$request->number} ({$request->type->getLabel()}) vence el {$request->due_on->format('d/m/Y')}")
                ->implode('; ');

            $staff->send("Solicitudes por vencer: {$requests->count()}", $detail, CustomerRequestResource::getUrl('index', panel: 'admin'));
        }

        $this->info("Solicitudes por vencer: {$requests->count()}");

        return self::SUCCESS;
    }
}
