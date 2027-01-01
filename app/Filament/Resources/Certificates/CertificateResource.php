<?php

namespace App\Filament\Resources\Certificates;

use App\Enums\CertificateStatus;
use App\Filament\Resources\Certificates\Pages\ListCertificates;
use App\Filament\Support\AcademyResource;
use App\Filament\Support\Domain;
use App\Filament\Support\ExcelExport;
use App\Filament\Support\Filters;
use App\Models\Certificate;
use App\Services\CertificateService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class CertificateResource extends AcademyResource
{
    protected static ?string $model = Certificate::class;

    protected static ?string $modelLabel = 'constancia';

    protected static ?string $pluralModelLabel = 'constancias';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Academia';

    protected static ?int $navigationSort = 40;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('folio')->label('Folio')->searchable()->copyable(),
                TextColumn::make('holder_name')->label('Estudiante')->searchable(['holder_name', 'holder_document'])->description(fn (Certificate $record): ?string => $record->holder_document),
                TextColumn::make('course_title')->label('Curso')->searchable()->wrap(),
                TextColumn::make('issued_at')->label('Expedida')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('status')->label('Estado')->badge()->tooltip(fn (Certificate $record): ?string => $record->status_reason),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(CertificateStatus::class),
                Filters::dates('issued_at', 'Expedida'),
            ])
            ->headerActions([
                ExcelExport::make('constancias', [
                    'Folio' => fn (Certificate $certificate): string => $certificate->folio,
                    'Estudiante' => fn (Certificate $certificate): string => $certificate->holder_name,
                    'Documento' => fn (Certificate $certificate): string => $certificate->holder_document ?? '',
                    'Curso' => fn (Certificate $certificate): string => $certificate->course_title,
                    'Horas' => fn (Certificate $certificate): int => $certificate->hours,
                    'Terminó' => fn (Certificate $certificate): string => $certificate->completed_on->format('Y-m-d'),
                    'Expedida' => fn (Certificate $certificate): string => $certificate->issued_at->format('Y-m-d'),
                    'Estado' => fn (Certificate $certificate): string => $certificate->status->getLabel(),
                    'Motivo' => fn (Certificate $certificate): string => $certificate->status_reason ?? '',
                    'Verificación' => fn (Certificate $certificate): string => $certificate->verificationUrl(),
                ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('download')
                        ->label('Descargar')
                        ->visible(fn (Certificate $record): bool => $record->status === CertificateStatus::Valid)
                        ->action(fn (Certificate $record, CertificateService $certificates): StreamedResponse => response()->streamDownload(
                            fn () => print ($certificates->pdf($record)->output()), "constancia-{$record->folio}.pdf")),
                    Action::make('verify')
                        ->label('Ver verificación pública')
                        ->url(fn (Certificate $record): string => $record->verificationUrl(), shouldOpenInNewTab: true),
                    Action::make('reissue')
                        ->label('Reexpedir')
                        ->visible(fn (Certificate $record): bool => $record->status !== CertificateStatus::Replaced)
                        ->modalDescription('Corrige antes los datos en Usuarios. Se crea un folio nuevo con esos datos y el actual deja de ser válido.')
                        ->schema([Textarea::make('reason')->label('Motivo')->required()->maxLength(500)])
                        ->action(fn (Action $action, Certificate $record, array $data, CertificateService $certificates) => Domain::run($action, 'Constancia reexpedida', fn (): string => "Folio nuevo: {$certificates->reissue($record, $data['reason'])->folio}")),
                    Action::make('revoke')
                        ->label('Anular')
                        ->color('danger')
                        ->visible(fn (Certificate $record): bool => $record->status === CertificateStatus::Valid)
                        ->modalDescription('La verificación pública mostrará que está anulada.')
                        ->schema([Textarea::make('reason')->label('Motivo')->required()->maxLength(500)])
                        ->action(fn (Action $action, Certificate $record, array $data, CertificateService $certificates) => Domain::run($action, 'Constancia anulada', fn () => $certificates->revoke($record, $data['reason']))),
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
            'index' => ListCertificates::route('/'),
        ];
    }
}
