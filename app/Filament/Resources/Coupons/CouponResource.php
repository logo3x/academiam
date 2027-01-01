<?php

namespace App\Filament\Resources\Coupons;

use App\Enums\CouponType;
use App\Filament\Resources\Coupons\Pages\ManageCoupons;
use App\Filament\Support\AcademyResource;
use App\Models\Coupon;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class CouponResource extends AcademyResource
{
    protected static ?string $model = Coupon::class;

    protected static ?string $modelLabel = 'cupón';

    protected static ?string $pluralModelLabel = 'cupones';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'code';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('code')->label('Código')->required()->maxLength(40)->alphaDash()->unique()->dehydrateStateUsing(fn (string $state): string => Str::upper($state)),
                Select::make('type')->label('Tipo')->options(CouponType::class)->default(CouponType::Percent)->required()->live(),
                TextInput::make('value')->label('Valor')->integer()->minValue(1)->required()
                    ->maxValue(fn (Get $get): int => in_array($get('type'), [CouponType::Percent, 'percent'], true) ? 100 : 100000000)
                    ->helperText('Porcentaje de 1 a 100, o valor en pesos.'),
                Select::make('course_id')->label('Solo para el curso')->relationship('course', 'title')->searchable()->preload()->placeholder('Todos los cursos y paquetes'),
                TextInput::make('max_uses')->label('Máximo de usos')->integer()->minValue(1)->placeholder('Sin límite'),
                DateTimePicker::make('starts_at')->label('Vigente desde')->seconds(false),
                DateTimePicker::make('ends_at')->label('Vigente hasta')->seconds(false)->after('starts_at'),
                Toggle::make('is_active')->label('Activo')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Código')->searchable()->copyable(),
                TextColumn::make('value')->label('Descuento')->formatStateUsing(fn (Coupon $record): string => $record->type === CouponType::Percent ? "{$record->value} %" : Money::format($record->value)),
                TextColumn::make('course.title')->label('Curso')->placeholder('Todos'),
                TextColumn::make('uses')->label('Usos')->state(fn (Coupon $record): string => $record->timesUsed().($record->max_uses ? " de {$record->max_uses}" : '')),
                TextColumn::make('ends_at')->label('Vigente hasta')->dateTime('d/m/Y H:i')->placeholder('Sin límite'),
                IconColumn::make('current')->label('Vigente')->boolean()->state(fn (Coupon $record): bool => $record->isCurrent()),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()->hidden(fn (Coupon $record): bool => $record->orders()->exists())]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCoupons::route('/'),
        ];
    }
}
