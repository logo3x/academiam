<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Notifications\AccountInvitation;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Password;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->forceFill($data);

        if ($record->isDirty('email')) {
            $record->forceFill(['email_verified_at' => null]);
        }

        $record->save();

        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('invite')
                ->label('Enviar enlace para crear clave')
                ->color('gray')
                ->requiresConfirmation()
                ->action(function (User $record): void {
                    $record->notify(new AccountInvitation(Password::broker('invitations')->createToken($record)));
                    Notification::make()->success()->title('Enlace enviado')->send();
                }),
            Action::make('resetMultiFactor')
                ->label('Restablecer doble verificación')
                ->color('danger')
                ->visible(fn (User $record): bool => $record->getAppAuthenticationSecret() !== null && ! $record->is(auth()->user()))
                ->requiresConfirmation()
                ->modalDescription('Úsalo si la persona perdió su celular. Comprueba antes su identidad.')
                ->action(function (User $record): void {
                    $record->saveAppAuthenticationSecret(null);
                    $record->saveAppAuthenticationRecoveryCodes(null);
                    Notification::make()->success()->title('Doble verificación restablecida')->send();
                }),
        ];
    }
}
