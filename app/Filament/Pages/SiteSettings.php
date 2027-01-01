<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class SiteSettings extends Page
{
    protected static ?string $title = 'Ajustes del sitio';

    protected static ?string $slug = 'ajustes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Sitio web';

    protected static ?int $navigationSort = 30;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() === true;
    }

    public function mount(): void
    {
        $this->form->fill(collect(config('academia.settings'))->map(fn (?string $value, string $key): ?string => Setting::read($key))->all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Portada')->schema([
                TextInput::make('hero_title')->label('Título')->required()->maxLength(120),
                Textarea::make('hero_text')->label('Texto')->required()->maxLength(300),
            ]),
            Section::make('Empresa y contacto')->columns(2)->schema([
                TextInput::make('company_name')->label('Razón social')->required()->maxLength(255),
                TextInput::make('company_tax_id')->label('NIT')->required()->maxLength(30),
                TextInput::make('contact_email')->label('Correo')->email()->maxLength(255),
                TextInput::make('contact_phone')->label('Teléfono')->maxLength(60),
                TextInput::make('contact_address')->label('Dirección')->maxLength(255),
                TextInput::make('contact_hours')->label('Horario de atención')->maxLength(255),
            ]),
            Section::make('Transferencias')->schema([
                Textarea::make('bank_details')->label('Datos de la cuenta')->rows(4)->maxLength(1000)->helperText('Se muestran al comprador que elige transferencia.'),
            ]),
            Section::make('Firma de las constancias')->columns(2)->schema([
                TextInput::make('signer_name')->label('Nombre')->maxLength(255),
                TextInput::make('signer_title')->label('Cargo')->maxLength(255),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label('Guardar')->submit('save')])]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        Setting::store($this->form->getState());

        Notification::make()->success()->title('Ajustes guardados')->send();
    }
}
