<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrders extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->isAdmin() === true;
    }

    public function table(Table $table): Table
    {
        return OrderResource::table($table)
            ->heading('Últimas ventas')
            ->query(Order::query())
            ->filters([])
            ->headerActions([])
            ->recordActions([])
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record->id]))
            ->searchable(false)
            ->defaultPaginationPageOption(5);
    }
}
