<?php

namespace App\Filament\Support;

use Filament\Forms\Components\DatePicker;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

class Filters
{
    public static function dates(string $column, string $label = 'Fecha'): Filter
    {
        return Filter::make($column)
            ->schema([
                DatePicker::make('from')->label("{$label}: desde"),
                DatePicker::make('until')->label("{$label}: hasta"),
            ])
            ->query(fn (Builder $query, array $data): Builder => $query
                ->when($data['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate($column, '>=', $date))
                ->when($data['until'] ?? null, fn (Builder $query, string $date) => $query->whereDate($column, '<=', $date)))
            ->indicateUsing(fn (array $data): array => array_filter([
                'from' => ($data['from'] ?? null) ? "{$label} desde {$data['from']}" : null,
                'until' => ($data['until'] ?? null) ? "{$label} hasta {$data['until']}" : null,
            ]));
    }
}
