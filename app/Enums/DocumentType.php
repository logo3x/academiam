<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DocumentType: string implements HasLabel
{
    case CitizenId = 'CC';
    case ForeignerId = 'CE';
    case IdentityCard = 'TI';
    case Passport = 'PA';
    case TemporaryPermit = 'PPT';
    case TaxId = 'NIT';

    public function getLabel(): string
    {
        return match ($this) {
            self::CitizenId => 'Cédula de ciudadanía',
            self::ForeignerId => 'Cédula de extranjería',
            self::IdentityCard => 'Tarjeta de identidad',
            self::Passport => 'Pasaporte',
            self::TemporaryPermit => 'Permiso por protección temporal',
            self::TaxId => 'NIT',
        };
    }
}
