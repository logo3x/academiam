<?php

namespace App\Filament\Support;

use Filament\Resources\Resource;
use Illuminate\Support\Str;

/** En español solo la primera palabra de un título lleva mayúscula. */
abstract class AcademyResource extends Resource
{
    public static function getTitleCaseModelLabel(): string
    {
        return Str::ucfirst(static::getModelLabel());
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return Str::ucfirst(static::getPluralModelLabel());
    }
}
