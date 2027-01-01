<?php

namespace App\Filament\Resources\Bundles;

use App\Filament\Resources\Bundles\Pages\ManageBundles;
use App\Filament\Support\AcademyResource;
use App\Models\Bundle;
use App\Models\Order;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

class BundleResource extends AcademyResource
{
    protected static ?string $model = Bundle::class;

    protected static ?string $modelLabel = 'paquete';

    protected static ?string $pluralModelLabel = 'paquetes de cursos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?int $navigationSort = 40;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('title')->label('Nombre')->required()->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Set $set, ?string $state, string $operation) => $operation === 'create' ? $set('slug', Str::slug($state ?? '')) : null),
                TextInput::make('slug')->label('Dirección web')->required()->maxLength(255)->alphaDash()->unique(),
                Textarea::make('summary')->label('Resumen')->required()->maxLength(500)->columnSpanFull(),
                Select::make('courses')->label('Cursos')->relationship('courses', 'title')->multiple()->preload()->required()->minItems(2)->columnSpanFull()
                    ->helperText('Se emite una constancia por curso. El paquete se vende solo si todos los cursos están publicados.'),
                TextInput::make('price')->label('Precio')->prefix('$')->integer()->minValue(0)->maxValue(100000000)->required(),
                DateTimePicker::make('starts_at')->label('Vigente desde')->seconds(false),
                DateTimePicker::make('ends_at')->label('Vigente hasta')->seconds(false)->after('starts_at'),
                Toggle::make('is_active')->label('Activo')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Nombre')->searchable(),
                TextColumn::make('courses_count')->label('Cursos')->counts('courses'),
                TextColumn::make('price')->label('Precio')->formatStateUsing(fn (int $state): string => Money::format($state))->sortable(),
                TextColumn::make('ends_at')->label('Vigente hasta')->dateTime('d/m/Y H:i')->placeholder('Sin límite'),
                IconColumn::make('current')->label('A la venta')->boolean()->state(fn (Bundle $record): bool => $record->isAvailable()),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->with('courses'))
            ->recordActions([EditAction::make(), DeleteAction::make()->hidden(fn (Bundle $record): bool => Order::query()->where('bundle_id', $record->id)->exists())]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBundles::route('/'),
        ];
    }
}
