<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Support\AcademyResource;
use App\Filament\Support\ExcelExport;
use App\Filament\Support\Filters;
use App\Models\Order;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class OrderResource extends AcademyResource
{
    protected static ?string $model = Order::class;

    protected static ?string $modelLabel = 'venta';

    protected static ?string $pluralModelLabel = 'ventas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?int $navigationSort = 10;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Orden')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('number')->label('Número'),
                TextEntry::make('status')->label('Estado')->badge(),
                TextEntry::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i'),
                TextEntry::make('description')->label('Compra'),
                TextEntry::make('quantity')->label('Cantidad'),
                TextEntry::make('unit_price')->label('Precio unitario')->formatStateUsing(fn (?int $state): string => Money::format($state)),
                TextEntry::make('discount')->label('Descuento')->formatStateUsing(fn (?int $state): string => Money::format($state)),
                TextEntry::make('coupon.code')->label('Cupón')->placeholder('Sin cupón'),
                TextEntry::make('total')->label('Total')->formatStateUsing(fn (?int $state): string => Money::format($state)),
                TextEntry::make('payment_method')->label('Medio de pago'),
                TextEntry::make('transfer_reference')->label('Comprobante')->placeholder('Sin comprobante'),
                TextEntry::make('paid_at')->label('Aprobada')->dateTime('d/m/Y H:i')->placeholder('Sin aprobar'),
                TextEntry::make('review_notes')->label('Notas')->placeholder('Sin notas')->columnSpanFull(),
            ]),
            Section::make('Comprador')->columns(2)->schema([
                TextEntry::make('buyer_name')->label('Nombre'),
                TextEntry::make('company_name')->label('Empresa')->placeholder('Persona natural'),
                TextEntry::make('buyer_document_number')->label('Documento')->formatStateUsing(fn (Order $record): string => "{$record->buyer_document_type->value} {$record->buyer_document_number}"),
                TextEntry::make('buyer_phone')->label('Celular'),
                TextEntry::make('buyer_email')->label('Correo')->copyable(),
                TextEntry::make('terms_accepted_at')->label('Aceptó términos')->formatStateUsing(fn (Order $record): string => $record->terms_accepted_at->format('d/m/Y H:i')." (versión {$record->terms_version})"),
            ]),
            Section::make('Estudiante')->columns(2)->visible(fn (Order $record): bool => $record->student_email !== null)->schema([
                TextEntry::make('student_name')->label('Nombre'),
                TextEntry::make('student_email')->label('Correo'),
                TextEntry::make('student_document_number')->label('Documento'),
            ]),
        ]);
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Order::query()->where('status', OrderStatus::UnderReview)->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Transferencias por verificar';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('Pedido')->formatStateUsing(fn (Order $record): string => $record->number)->sortable()
                    ->searchable(query: fn (Builder $query, string $search) => ctype_digit($search) ? $query->orWhere('id', (int) $search - 1000) : $query),
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('buyer_name')->label('Comprador')->searchable(['buyer_name', 'buyer_email', 'company_name', 'buyer_document_number'])->description(fn (Order $record): ?string => $record->company_name),
                TextColumn::make('description')->label('Curso')->wrap()->formatStateUsing(fn (Order $record): string => $record->isCompanyPurchase() ? "{$record->description} ({$record->quantity} cupos)" : $record->description),
                TextColumn::make('total')->label('Valor')->formatStateUsing(fn (?int $state): string => Money::format($state))->sortable(),
                TextColumn::make('payment_method')->label('Medio'),
                TextColumn::make('status')->label('Pago')->badge(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(OrderStatus::class)->multiple(),
                SelectFilter::make('payment_method')->label('Medio de pago')->options(PaymentMethod::class),
                Filters::dates('created_at'),
            ])
            ->headerActions([
                ExcelExport::make('ventas', [
                    'Pedido' => fn (Order $order): string => $order->number,
                    'Fecha' => fn (Order $order): string => $order->created_at->format('Y-m-d H:i'),
                    'Aprobada' => fn (Order $order): string => $order->paid_at?->format('Y-m-d H:i') ?? '',
                    'Estado' => fn (Order $order): string => $order->status->getLabel(),
                    'Medio' => fn (Order $order): string => $order->payment_method->getLabel(),
                    'Compra' => fn (Order $order): string => $order->description,
                    'Cantidad' => fn (Order $order): int => $order->quantity,
                    'Descuento' => fn (Order $order): int => $order->discount,
                    'Total' => fn (Order $order): int => $order->total,
                    'Empresa' => fn (Order $order): string => $order->company_name ?? '',
                    'Comprador' => fn (Order $order): string => $order->buyer_name,
                    'Tipo de documento' => fn (Order $order): string => $order->buyer_document_type->value,
                    'Documento' => fn (Order $order): string => $order->buyer_document_number,
                    'Correo' => fn (Order $order): string => $order->buyer_email,
                    'Celular' => fn (Order $order): string => $order->buyer_phone,
                ]),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
