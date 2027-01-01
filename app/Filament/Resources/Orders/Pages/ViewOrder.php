<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Support\Domain;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderFulfillment;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('receipt')
                ->label('Ver soporte')
                ->color('gray')
                ->visible(fn (Order $record): bool => $record->receipt_path !== null)
                ->url(fn (Order $record): string => route('staff.receipt', $record), shouldOpenInNewTab: true),
            Action::make('approve')
                ->label('Aprobar transferencia')
                ->color('success')
                ->visible(fn (Order $record): bool => $record->payment_method === PaymentMethod::Transfer && $record->paid_at === null)
                ->modalDescription('Confirma primero en el banco que el dinero llegó. Al aprobar se activa el acceso.')
                ->schema([
                    TextInput::make('received_amount')->label('Valor recibido')->prefix('$')->integer()->required(),
                    TextInput::make('bank_reference')->label('Número de transacción del banco')->required()->maxLength(100)
                        ->default(fn (Order $record): ?string => $record->transfer_reference)
                        ->unique(Payment::class, 'transaction_id', ignoreRecord: false)
                        ->validationMessages(['unique' => 'Ese número de transacción ya se usó en otra orden.']),
                ])
                ->action(fn (Action $action, Order $record, array $data, OrderFulfillment $fulfillment) => Domain::run($action, 'Transferencia aprobada', fn () => $fulfillment
                    ->approveTransfer($record, auth()->user(), (int) $data['received_amount'], $data['bank_reference']))),
            Action::make('reject')
                ->label('Rechazar')
                ->color('danger')
                ->visible(fn (Order $record): bool => $record->status === OrderStatus::UnderReview)
                ->schema([Textarea::make('reason')->label('Motivo')->required()->maxLength(500)->helperText('El comprador lo recibe por correo.')])
                ->action(fn (Action $action, Order $record, array $data, OrderFulfillment $fulfillment) => Domain::run($action, 'Soporte rechazado', fn () => $fulfillment->rejectTransfer($record, $data['reason']))),
            Action::make('refund')
                ->label('Registrar devolución')
                ->color('danger')
                ->visible(fn (Order $record): bool => $record->status === OrderStatus::Paid)
                ->modalDescription('Haz primero la devolución en Wompi o en el banco. Este registro cancela el acceso a los cursos de la orden. Las constancias ya expedidas se anulan aparte.')
                ->schema([Textarea::make('notes')->label('Notas')->required()->maxLength(500)->placeholder('Número de la devolución, fecha y motivo')])
                ->action(fn (Action $action, Order $record, array $data, OrderFulfillment $fulfillment) => Domain::run($action, 'Devolución registrada', fn () => $fulfillment->registerRefund($record, $data['notes']))),
        ];
    }
}
