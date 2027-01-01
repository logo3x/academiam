<?php

namespace App\Filament\Support;

use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class Domain
{
    /** Ejecuta una operación de negocio y muestra su error sin cerrar la ventana. */
    public static function run(Action $action, string $success, Closure $operation): void
    {
        try {
            $result = $operation();
        } catch (ValidationException $exception) {
            Notification::make()
                ->danger()
                ->title('No se pudo completar')
                ->body(implode(' ', $exception->validator->errors()->all()))
                ->persistent()
                ->send();

            $action->halt();
        }

        $action->getRecord()?->refresh();

        Notification::make()->success()->title($success)->body(is_string($result ?? null) ? $result : null)->send();
    }
}
