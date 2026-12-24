<?php

namespace App\Console\Commands;

use App\Exceptions\BackupException;
use App\Services\BackupManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('copias:restaurar {archivo : Nombre de la copia, o la ruta completa del .zip}')]
#[Description('Vuelve la base de datos y las imágenes a una copia anterior')]
class RestoreBackup extends Command
{
    public function handle(BackupManager $backups): int
    {
        $archive = (string) $this->argument('archivo');
        $path = $backups->all()->firstWhere('name', $archive)['path'] ?? $archive;

        if (! is_file($path)) {
            $this->components->error('No existe esa copia.');

            return self::FAILURE;
        }

        if (! $this->confirm('Todo lo cargado después de esa copia deja de verse. ¿Continuar?')) {
            return self::FAILURE;
        }

        try {
            $previous = $backups->restore($path);
        } catch (BackupException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        // An older copy may be missing the latest tables.
        $this->call('migrate', ['--force' => true]);
        $this->call('cache:clear');
        $this->components->info("Listo. Lo que había antes quedó guardado en {$previous}");

        return self::SUCCESS;
    }
}
