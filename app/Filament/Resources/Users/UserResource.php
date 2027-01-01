<?php

namespace App\Filament\Resources\Users;

use App\Enums\DocumentType;
use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Support\AcademyResource;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use UnitEnum;

class UserResource extends AcademyResource
{
    protected static ?string $model = User::class;

    protected static ?string $modelLabel = 'usuario';

    protected static ?string $pluralModelLabel = 'usuarios';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')->label('Nombre completo')->required()->maxLength(255),
                TextInput::make('email')->label('Correo')->email()->required()->maxLength(255)->unique()->dehydrateStateUsing(fn (string $state): string => Str::lower($state)),
                Select::make('role')->label('Rol')->options(UserRole::class)->required()->default(UserRole::Teacher)->disabled(fn (?User $record): bool => $record?->is(auth()->user()) === true),
                Toggle::make('is_active')->label('Cuenta activa')->default(true)->inline(false)->disabled(fn (?User $record): bool => $record?->is(auth()->user()) === true),
                Select::make('document_type')->label('Tipo de documento')->options(DocumentType::class),
                TextInput::make('document_number')->label('Número de documento')->maxLength(30),
                TextInput::make('phone')->label('Celular')->tel()->maxLength(30),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable(['name', 'email', 'document_number'])->description(fn (User $record): string => $record->email),
                TextColumn::make('role')->label('Rol')->badge(),
                TextColumn::make('document_number')->label('Documento')->formatStateUsing(fn (User $record): ?string => $record->documentLabel())->placeholder('Sin dato'),
                IconColumn::make('email_verified_at')->label('Correo confirmado')->boolean()->state(fn (User $record): bool => $record->hasVerifiedEmail()),
                IconColumn::make('is_active')->label('Activa')->boolean(),
                TextColumn::make('created_at')->label('Creada')->date('d/m/Y')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('role')->label('Rol')->options(UserRole::class),
                TernaryFilter::make('is_active')->label('Cuenta activa'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
