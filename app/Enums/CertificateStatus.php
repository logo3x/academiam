<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CertificateStatus: string implements HasColor, HasLabel
{
    case Valid = 'valid';
    case Replaced = 'replaced';
    case Revoked = 'revoked';

    public function getLabel(): string
    {
        return match ($this) {
            self::Valid => 'Vigente',
            self::Replaced => 'Reemplazada',
            self::Revoked => 'Anulada',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Valid => 'success',
            self::Replaced => 'warning',
            self::Revoked => 'danger',
        };
    }
}
