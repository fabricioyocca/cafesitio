<?php

namespace App\Console\Commands;

use App\Exceptions\BackupException;
use App\Services\BackupManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('copias:crear {--diaria : No hace nada si ya hay una copia de hoy}')]
#[Description('Guarda una copia de la base de datos y las imágenes')]
class CreateBackup extends Command
{
    public function handle(BackupManager $backups): int
    {
        if ($this->option('diaria') && $backups->hasOneFromToday()) {
            return self::SUCCESS;
        }

        try {
            $this->components->info('Copia guardada en '.$backups->create());
        } catch (BackupException $exception) {
            report($exception);
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
