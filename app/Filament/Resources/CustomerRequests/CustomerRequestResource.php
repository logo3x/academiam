<?php

namespace App\Filament\Resources\CustomerRequests;

use App\Enums\RequestStatus;
use App\Enums\RequestType;
use App\Filament\Resources\CustomerRequests\Pages\ListCustomerRequests;
use App\Filament\Resources\CustomerRequests\Pages\ViewCustomerRequest;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Support\AcademyResource;
use App\Filament\Support\ExcelExport;
use App\Filament\Support\Filters;
use App\Models\CustomerRequest;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CustomerRequestResource extends AcademyResource
{
    protected static ?string $model = CustomerRequest::class;

    protected static ?string $modelLabel = 'solicitud';

    protected static ?string $pluralModelLabel = 'solicitudes y PQR';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Atención';

    protected static ?int $navigationSort = 10;

    public static function getNavigationBadge(): ?string
    {
        $count = CustomerRequest::query()->where('status', RequestStatus::Open)->count();

        return $count ? (string) $count : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Solicitud')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('number')->label('Radicado'),
                TextEntry::make('type')->label('Tipo')->badge(),
                TextEntry::make('status')->label('Estado')->badge(),
                TextEntry::make('created_at')->label('Recibida')->dateTime('d/m/Y H:i'),
                TextEntry::make('due_on')->label('Fecha límite')->date('d/m/Y')->placeholder('Sin plazo legal')->color(fn (CustomerRequest $record): ?string => $record->isOverdue() ? 'danger' : null),
                TextEntry::make('order.number')->label('Pedido')->placeholder('Sin pedido')->url(fn (CustomerRequest $record): ?string => $record->order_id ? OrderResource::getUrl('view', ['record' => $record->order_id]) : null),
                TextEntry::make('name')->label('Nombre'),
                TextEntry::make('email')->label('Correo')->copyable(),
                TextEntry::make('phone')->label('Celular')->placeholder('Sin dato'),
                TextEntry::make('company')->label('Empresa')->placeholder('Sin dato'),
                TextEntry::make('service.name')->label('Servicio')->placeholder('Sin dato'),
                TextEntry::make('subject')->label('Asunto'),
                TextEntry::make('message')->label('Mensaje')->columnSpanFull(),
                TextEntry::make('response')->label('Respuesta')->placeholder('Sin responder')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->label('Radicado')->searchable(),
                TextColumn::make('type')->label('Tipo')->badge(),
                TextColumn::make('name')->label('Nombre')->searchable(['name', 'email', 'company'])->description(fn (CustomerRequest $record): ?string => $record->company),
                TextColumn::make('subject')->label('Asunto')->wrap(),
                TextColumn::make('created_at')->label('Recibida')->dateTime('d/m/Y')->sortable(),
                TextColumn::make('due_on')->label('Fecha límite')->date('d/m/Y')->sortable()->placeholder('Sin plazo')->color(fn (CustomerRequest $record): ?string => $record->isOverdue() ? 'danger' : null),
                TextColumn::make('status')->label('Estado')->badge(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('type')->label('Tipo')->options(RequestType::class)->multiple(),
                SelectFilter::make('status')->label('Estado')->options(RequestStatus::class),
                Filters::dates('created_at', 'Recibida'),
            ])
            ->headerActions([
                ExcelExport::make('solicitudes', [
                    'Radicado' => fn (CustomerRequest $request): string => $request->number,
                    'Tipo' => fn (CustomerRequest $request): string => $request->type->getLabel(),
                    'Estado' => fn (CustomerRequest $request): string => $request->status->getLabel(),
                    'Recibida' => fn (CustomerRequest $request): string => $request->created_at->format('Y-m-d H:i'),
                    'Fecha límite' => fn (CustomerRequest $request): string => $request->due_on?->format('Y-m-d') ?? '',
                    'Respondida' => fn (CustomerRequest $request): string => $request->answered_at?->format('Y-m-d H:i') ?? '',
                    'Nombre' => fn (CustomerRequest $request): string => $request->name,
                    'Correo' => fn (CustomerRequest $request): string => $request->email,
                    'Empresa' => fn (CustomerRequest $request): string => $request->company ?? '',
                    'Asunto' => fn (CustomerRequest $request): string => $request->subject,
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
            'index' => ListCustomerRequests::route('/'),
            'view' => ViewCustomerRequest::route('/{record}'),
        ];
    }
}
