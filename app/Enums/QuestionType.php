<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum QuestionType: string implements HasLabel
{
    case Single = 'single';
    case Multiple = 'multiple';
    case TrueFalse = 'true_false';

    public function getLabel(): string
    {
        return match ($this) {
            self::Single => 'Opción única',
            self::Multiple => 'Opción múltiple',
            self::TrueFalse => 'Verdadero o falso',
        };
    }
}
