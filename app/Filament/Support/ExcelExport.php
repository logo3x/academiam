<?php

namespace App\Filament\Support;

use App\Support\Spreadsheet;
use Closure;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Contracts\HasTable;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExport
{
    /**
     * Descarga en Excel lo que muestra la tabla, con los filtros aplicados.
     *
     * @param  array<string, Closure>  $columns
     */
    public static function make(string $name, array $columns): Action
    {
        return Action::make('export')
            ->label('Descargar Excel')
            ->icon(Heroicon::ArrowDownTray)
            ->color('gray')
            ->action(function (HasTable $livewire) use ($name, $columns): StreamedResponse {
                $rows = (function () use ($livewire, $columns) {
                    foreach ($livewire->getFilteredSortedTableQuery()->lazy(500) as $record) {
                        yield array_map(fn (Closure $value) => $value($record), array_values($columns));
                    }
                })();

                return Spreadsheet::download($name.'-'.now()->format('Y-m-d').'.xlsx', array_keys($columns), $rows);
            });
    }
}
