<?php

namespace App\Filament\Resources\SeatPacks;

use App\Enums\OrderStatus;
use App\Filament\Resources\Enrollments\EnrollmentResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\SeatPacks\Pages\ListSeatPacks;
use App\Filament\Support\AcademyResource;
use App\Filament\Support\Domain;
use App\Models\SeatPack;
use App\Services\SeatImporter;
use App\Support\Spreadsheet;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class SeatPackResource extends AcademyResource
{
    protected static ?string $model = SeatPack::class;

    protected static ?string $modelLabel = 'cupos de empresa';

    protected static ?string $pluralModelLabel = 'cupos de empresas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static string|UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?int $navigationSort = 15;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company_name')->label('Empresa')->searchable(),
                TextColumn::make('course.title')->label('Curso')->wrap(),
                TextColumn::make('order_id')->label('Pedido')->formatStateUsing(fn (SeatPack $record): string => $record->order->number)->url(fn (SeatPack $record): string => OrderResource::getUrl('view', ['record' => $record->order_id])),
                TextColumn::make('enrollments_count')->label('Usados')->counts('enrollments'),
                TextColumn::make('seats')->label('Cupos'),
                TextColumn::make('order.status')->label('Pago')->badge(),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['course', 'order']))
            ->defaultSort('id', 'desc')
            ->headerActions([
                Action::make('template')
                    ->label('Descargar plantilla')
                    ->color('gray')
                    ->action(fn (): StreamedResponse => Spreadsheet::download('plantilla-participantes.xlsx', SeatImporter::HEADINGS, [])),
            ])
            ->recordActions([
                Action::make('import')
                    ->label('Cargar participantes')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->visible(fn (SeatPack $record): bool => $record->order->status === OrderStatus::Paid)
                    ->modalDescription(fn (SeatPack $record): string => "Cupos disponibles: {$record->availableSeats()}. Usa la plantilla de Excel. Si una fila tiene errores no se carga ninguna.")
                    ->schema([
                        FileUpload::make('file')->label('Archivo de Excel')->required()->maxSize(2048)->disk('local')->visibility('private')->directory('imports')
                            ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']),
                        Checkbox::make('authorized')->label('La empresa confirmó que tiene autorización para entregar estos datos')->accepted(),
                    ])
                    ->action(function (Action $action, SeatPack $record, array $data, SeatImporter $importer): void {
                        try {
                            Domain::run($action, 'Participantes cargados', function () use ($record, $data, $importer): string {
                                $result = $importer->import($record, Storage::disk('local')->path($data['file']));

                                return "Matriculados: {$result['enrolled']}. Ya tenían acceso: {$result['skipped']}.";
                            });
                        } finally {
                            Storage::disk('local')->delete($data['file']);
                        }
                    }),
                Action::make('participants')
                    ->label('Ver avance')
                    ->icon(Heroicon::OutlinedUsers)
                    ->url(fn (SeatPack $record): string => EnrollmentResource::getUrl('index', ['filters' => ['seat_pack_id' => ['value' => $record->id]]])),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSeatPacks::route('/'),
        ];
    }
}
