<?php

namespace App\Filament\Resources\Payments;

use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Support\AcademyResource;
use App\Filament\Support\ExcelExport;
use App\Filament\Support\Filters;
use App\Models\Payment;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PaymentResource extends AcademyResource
{
    protected static ?string $model = Payment::class;

    protected static ?string $modelLabel = 'pago';

    protected static ?string $pluralModelLabel = 'conciliación de pagos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?int $navigationSort = 20;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference')->label('Referencia')->searchable()->copyable(),
                TextColumn::make('order_id')->label('Pedido')->formatStateUsing(fn (Payment $record): string => $record->order->number)->url(fn (Payment $record): string => OrderResource::getUrl('view', ['record' => $record->order_id])),
                TextColumn::make('approved_at')->label('Aprobado')->dateTime('d/m/Y H:i')->placeholder('Sin aprobar')->sortable(),
                TextColumn::make('method')->label('Medio')->placeholder('Sin dato'),
                TextColumn::make('status')->label('Estado')->badge(),
                TextColumn::make('amount')->label('Esperado')->formatStateUsing(fn (?int $state): string => Money::format($state)),
                TextColumn::make('received_amount')->label('Recibido')->formatStateUsing(fn (?int $state): string => Money::format($state))->placeholder('Sin abono'),
                TextColumn::make('fee')->label('Comisión estimada')->formatStateUsing(fn (?int $state): string => Money::format($state))->placeholder('Sin dato'),
                TextColumn::make('net')->label('Neto estimado')->state(fn (Payment $record): string => $record->received_amount === null ? 'Sin abono' : Money::format($record->netAmount())),
                IconColumn::make('reconciled_at')->label('Conciliado')->boolean()->state(fn (Payment $record): bool => $record->reconciled_at !== null),
                TextColumn::make('issue')->label('Novedad')->color('danger')->wrap()->placeholder('Ninguna'),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->with('order'))
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(PaymentStatus::class),
                TernaryFilter::make('reconciled_at')->label('Conciliado')->nullable(),
                Filter::make('issue')->label('Solo con novedades')->query(fn (Builder $query) => $query->whereNotNull('issue')),
                Filters::dates('approved_at', 'Aprobado'),
            ])
            ->headerActions([
                ExcelExport::make('conciliacion', [
                    'Referencia' => fn (Payment $payment): string => $payment->reference,
                    'Transacción' => fn (Payment $payment): string => $payment->transaction_id ?? '',
                    'Pedido' => fn (Payment $payment): string => $payment->order->number,
                    'Aprobado' => fn (Payment $payment): string => $payment->approved_at?->format('Y-m-d H:i') ?? '',
                    'Medio' => fn (Payment $payment): string => $payment->method ?? '',
                    'Estado' => fn (Payment $payment): string => $payment->status->getLabel(),
                    'Esperado' => fn (Payment $payment): int => $payment->amount,
                    'Recibido' => fn (Payment $payment): int => $payment->received_amount ?? 0,
                    'Comisión estimada' => fn (Payment $payment): int => $payment->fee ?? 0,
                    'Neto estimado' => fn (Payment $payment): int => $payment->netAmount(),
                    'Conciliado' => fn (Payment $payment): string => $payment->reconciled_at?->format('Y-m-d') ?? '',
                    'Novedad' => fn (Payment $payment): string => $payment->issue ?? '',
                    'Notas' => fn (Payment $payment): string => $payment->reconciliation_notes ?? '',
                ]),
            ])
            ->recordActions([
                Action::make('reconcile')
                    ->label('Conciliar')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->visible(fn (Payment $record): bool => $record->approved_at !== null && $record->reconciled_at === null)
                    ->modalDescription('Confirma que el abono aparece en el extracto del banco.')
                    ->fillForm(fn (Payment $record): array => ['fee' => $record->fee ?? 0])
                    ->schema([
                        TextInput::make('fee')->label('Comisión cobrada')->prefix('$')->integer()->minValue(0)->required()->helperText('Ajusta el valor estimado con el del extracto.'),
                        Textarea::make('notes')->label('Notas')->maxLength(500)->required(fn (Payment $record): bool => $record->issue !== null),
                    ])
                    ->action(fn (Payment $record, array $data) => $record->update([
                        'fee' => $data['fee'],
                        'reconciliation_notes' => $data['notes'],
                        'reconciled_at' => now(),
                        'reconciled_by' => auth()->id(),
                    ])),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPayments::route('/'),
        ];
    }
}
