<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('academia:create-admin {--name=} {--email=}')]
#[Description('Crea el primer administrador del panel')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $data = [
            'name' => $this->option('name') ?? text('Nombre completo', required: true),
            'email' => Str::lower($this->option('email') ?? text('Correo', required: true)),
            'password' => password('Clave', required: true, hint: 'Mínimo 10 caracteres, con letras y números'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        (new User)->forceFill([...$data, 'role' => UserRole::Admin, 'email_verified_at' => now()])->save();

        $this->info('Administrador creado. Al ingresar a /admin se pedirá activar la doble verificación.');

        return self::SUCCESS;
    }
}
