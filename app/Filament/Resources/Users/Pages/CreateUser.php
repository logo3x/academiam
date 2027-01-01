<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Notifications\AccountInvitation;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /** La persona crea su propia clave con el enlace que recibe por correo. */
    protected function handleRecordCreation(array $data): Model
    {
        $user = new User;
        $user->forceFill([...$data, 'password' => Str::password(40)])->save();
        $user->notify(new AccountInvitation(Password::broker('invitations')->createToken($user)));

        return $user;
    }
}
