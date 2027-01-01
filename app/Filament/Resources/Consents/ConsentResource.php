<?php

namespace App\Filament\Resources\Consents;

use App\Enums\ConsentPurpose;
use App\Filament\Resources\Consents\Pages\ListConsents;
use App\Filament\Support\AcademyResource;
use App\Filament\Support\ExcelExport;
use App\Models\Consent;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class ConsentResource extends AcademyResource
{
    protected static ?string $model = Consent::class;

    protected static ?string $modelLabel = 'autorización';

    protected static ?string $pluralModelLabel = 'autorizaciones de datos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 20;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('email')->label('Correo')->searchable(),
                TextColumn::make('purpose')->label('Finalidad')->wrap(),
                TextColumn::make('policy_version')->label('Versión'),
                TextColumn::make('channel')->label('Canal'),
                TextColumn::make('ip_address')->label('IP')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('granted_at')->label('Otorgada')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('revoked_at')->label('Retirada')->dateTime('d/m/Y H:i')->placeholder('Vigente'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('purpose')->label('Finalidad')->options(ConsentPurpose::class),
                TernaryFilter::make('revoked_at')->label('Retirada')->nullable(),
            ])
            ->headerActions([
                ExcelExport::make('autorizaciones', [
                    'Correo' => fn (Consent $consent): string => $consent->email,
                    'Finalidad' => fn (Consent $consent): string => $consent->purpose->getLabel(),
                    'Versión' => fn (Consent $consent): string => $consent->policy_version,
                    'Canal' => fn (Consent $consent): string => $consent->channel,
                    'IP' => fn (Consent $consent): string => $consent->ip_address ?? '',
                    'Otorgada' => fn (Consent $consent): string => $consent->granted_at->format('Y-m-d H:i:s'),
                    'Retirada' => fn (Consent $consent): string => $consent->revoked_at?->format('Y-m-d H:i:s') ?? '',
                ]),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListConsents::route('/'),
        ];
    }
}
