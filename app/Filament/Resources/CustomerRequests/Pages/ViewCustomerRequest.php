<?php

namespace App\Filament\Resources\CustomerRequests\Pages;

use App\Enums\OrderStatus;
use App\Enums\RequestStatus;
use App\Enums\RequestType;
use App\Filament\Resources\CustomerRequests\CustomerRequestResource;
use App\Filament\Support\Domain;
use App\Models\CustomerRequest;
use App\Services\CustomerRequestService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Validation\ValidationException;

class ViewCustomerRequest extends ViewRecord
{
    protected static string $resource = CustomerRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('answer')
                ->label('Responder')
                ->visible(fn (CustomerRequest $record): bool => $record->status === RequestStatus::Open)
                ->modalDescription(fn (CustomerRequest $record): string => $record->type === RequestType::Withdrawal
                    ? 'Registra antes la devolución en la venta. Al responder, la solicitud sale de las alertas.'
                    : 'La respuesta se envía al correo del solicitante.')
                ->schema([Textarea::make('response')->label('Respuesta')->required()->rows(8)->maxLength(5000)])
                ->action(fn (Action $action, CustomerRequest $record, array $data, CustomerRequestService $requests) => Domain::run($action, 'Respuesta enviada', function () use ($record, $data, $requests): void {
                    if ($record->type === RequestType::Withdrawal && $record->order->status === OrderStatus::Paid) {
                        throw ValidationException::withMessages(['response' => 'La devolución de esta venta aún no está registrada. Regístrala o cierra el retracto como no procedente.']);
                    }

                    $requests->answer($record, auth()->user(), $data['response']);
                })),
            Action::make('decline')
                ->label('Retracto no procedente')
                ->color('danger')
                ->visible(fn (CustomerRequest $record): bool => $record->type === RequestType::Withdrawal && $record->status === RequestStatus::Open)
                ->modalDescription('Explica la razón legal. La respuesta se envía al comprador y su acceso continúa.')
                ->schema([Textarea::make('response')->label('Respuesta')->required()->rows(8)->maxLength(5000)])
                ->action(fn (Action $action, CustomerRequest $record, array $data, CustomerRequestService $requests) => Domain::run($action, 'Respuesta enviada', fn () => $requests->answer($record, auth()->user(), $data['response']))),
            Action::make('close')
                ->label('Cerrar')
                ->color('gray')
                ->visible(fn (CustomerRequest $record): bool => $record->status === RequestStatus::Answered || in_array($record->type, [RequestType::Contact, RequestType::Quote], true) && $record->status === RequestStatus::Open)
                ->requiresConfirmation()
                ->action(fn (CustomerRequest $record) => $record->update(['status' => RequestStatus::Closed])),
        ];
    }
}
