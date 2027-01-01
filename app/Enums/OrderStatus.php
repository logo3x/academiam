<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case UnderReview = 'under_review';
    case Paid = 'paid';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case Refunded = 'refunded';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente de pago',
            self::UnderReview => 'Por verificar',
            self::Paid => 'Aprobado',
            self::Rejected => 'Rechazado',
            self::Expired => 'Vencido',
            self::Refunded => 'Reembolsado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::UnderReview => 'warning',
            self::Paid => 'success',
            self::Rejected => 'danger',
            self::Expired => 'gray',
            self::Refunded => 'info',
        };
    }
}
