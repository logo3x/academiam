<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;

class StudentAccounts
{
    /**
     * Busca la cuenta por correo o la crea sin clave utilizable.
     * Una cuenta nueva solo se activa con el enlace que llega a ese correo.
     *
     * @param  array{name: string, email: string, document_type?: mixed, document_number?: string|null, phone?: string|null}  $data
     */
    public function findOrCreate(array $data): User
    {
        $email = Str::lower(trim($data['email']));

        return User::query()->where('email', $email)->first() ?? User::query()->create([
            'name' => $data['name'],
            'email' => $email,
            'document_type' => $data['document_type'] ?? null,
            'document_number' => $data['document_number'] ?? null,
            'phone' => $data['phone'] ?? null,
            'password' => Str::password(40),
        ]);
    }
}
