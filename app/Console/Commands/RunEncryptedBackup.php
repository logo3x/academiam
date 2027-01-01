<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/** spatie/laravel-backup guarda sin cifrar cuando no hay clave; aquí se impide. */
#[Signature('academia:backup')]
#[Description('Crea la copia cifrada de la base de datos y los archivos')]
class RunEncryptedBackup extends Command
{
    public function handle(): int
    {
        if (blank(config('backup.backup.password'))) {
            $message = 'La copia no se ejecutó: falta BACKUP_ARCHIVE_PASSWORD.';
            Log::error($message);
            $this->error($message);

            return self::FAILURE;
        }

        return $this->call('backup:run');
    }
}
