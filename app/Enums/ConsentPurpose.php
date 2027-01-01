<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ConsentPurpose: string implements HasLabel
{
    case Service = 'service';
    case Marketing = 'marketing';

    public function getLabel(): string
    {
        return match ($this) {
            self::Service => 'Prestar el servicio académico, procesar compras y emitir constancias',
            self::Marketing => 'Recibir información sobre nuevos cursos y promociones',
        };
    }
}
