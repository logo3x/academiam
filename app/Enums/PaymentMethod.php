<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasLabel
{
    case Online = 'online';
    case Transfer = 'transfer';
    case Free = 'free';

    public function getLabel(): string
    {
        return match ($this) {
            self::Online => 'Pago en línea',
            self::Transfer => 'Transferencia',
            self::Free => 'Sin costo',
        };
    }
}
