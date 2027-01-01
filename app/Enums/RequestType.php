<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RequestType: string implements HasColor, HasLabel
{
    case Quote = 'quote';
    case Contact = 'contact';
    case Petition = 'petition';
    case Complaint = 'complaint';
    case Claim = 'claim';
    case PersonalData = 'personal_data';
    case Withdrawal = 'withdrawal';

    public function getLabel(): string
    {
        return match ($this) {
            self::Quote => 'Cotización',
            self::Contact => 'Contacto',
            self::Petition => 'Petición',
            self::Complaint => 'Queja',
            self::Claim => 'Reclamo',
            self::PersonalData => 'Datos personales',
            self::Withdrawal => 'Retracto',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Quote => 'primary',
            self::Contact => 'gray',
            self::Petition => 'info',
            self::Complaint => 'warning',
            self::Claim => 'danger',
            self::PersonalData => 'info',
            self::Withdrawal => 'danger',
        };
    }
}
