<?php

namespace App\Services\Backups;

use App\Exceptions\BackupException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use Throwable;

class SqliteDump implements DatabaseDump
{
    public function entry(): string
    {
        return 'base.sqlite';
    }

    /**
     * Unlike copying the file, this is safe while somebody is writing.
     */
    public function write(string $file): void
    {
        DB::statement('VACUUM INTO ?', [$file]);
    }

    public function ensureIsHealthy(string $file): void
    {
        try {
            $pdo = new PDO("sqlite:{$file}");
            $isHealthy = $pdo->query('PRAGMA integrity_check')->fetchColumn() === 'ok'
                && $pdo->query("SELECT count(*) FROM sqlite_master WHERE name = 'migrations'")->fetchColumn() > 0;
        } catch (Throwable) {
            $isHealthy = false;
        }

        if (! $isHealthy) {
            throw new BackupException('La base de datos de la copia está dañada.');
        }
    }

    public function load(string $file): void
    {
        $database = DB::connection()->getDatabaseName();

        if (! File::isFile($database)) {
            throw new BackupException('Solo se puede restaurar una base SQLite guardada en un archivo.');
        }

        DB::purge();
        File::copy($file, "{$database}.restaurada");
        chmod("{$database}.restaurada", fileperms($database) & 0777);
        File::move("{$database}.restaurada", $database);
        File::delete(["{$database}-wal", "{$database}-shm", "{$database}-journal"]);
    }
}
