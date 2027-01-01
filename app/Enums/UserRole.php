<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasColor, HasLabel
{
    case Admin = 'admin';
    case Teacher = 'teacher';
    case Student = 'student';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Teacher => 'Docente',
            self::Student => 'Estudiante',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Admin => 'primary',
            self::Teacher => 'info',
            self::Student => 'gray',
        };
    }
}
