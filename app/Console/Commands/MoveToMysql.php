<?php

namespace App\Console\Commands;

use App\Exceptions\BackupException;
use App\Exceptions\DatabaseTransferException;
use App\Services\BackupManager;
use App\Services\DatabaseTransfer;
use App\Services\MysqlServer;
use App\Support\EnvironmentFile;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;

#[Signature('base:pasar-a-mysql {--host=127.0.0.1} {--port=3306} {--admin=root : Usuario de MySQL que puede crear bases} {--base=manina} {--usuario=manina}')]
#[Description('Pasa todos los datos de SQLite a una base MySQL nueva y deja el sitio usándola')]
class MoveToMysql extends Command
{
    private const CONNECTION = 'mysql_nueva';

    public function handle(BackupManager $backups, MysqlServer $mysql, DatabaseTransfer $transfer): int
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->components->error('El sitio ya no usa SQLite: no hay nada para pasar.');

            return self::FAILURE;
        }

        $target = ['host' => $this->option('host'), 'port' => $this->option('port'), 'database' => $this->option('base'), 'username' => $this->option('usuario')];
        $this->line("  Se va a crear la base «{$target['database']}» y el usuario «{$target['username']}» en MySQL ({$target['host']}:{$target['port']}).");
        $this->line('  La contraseña que escribas se usa solo para eso y no se guarda.');

        try {
            $server = new PDO(
                "mysql:host={$target['host']};port={$target['port']}",
                $this->option('admin'),
                (string) $this->secret("Contraseña de «{$this->option('admin')}» en MySQL"),
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
            );
        } catch (PDOException $exception) {
            $this->components->error("MySQL no dejó entrar: {$exception->getMessage()}");

            return self::FAILURE;
        }

        $wasDown = $this->laravel->isDownForMaintenance();
        $isCreated = $isDone = false;

        try {
            // Nobody can order or charge meanwhile, or it would stay in the old database.
            $wasDown || $this->callSilently('down');
            $this->components->info('Copia de seguridad: '.$backups->create());
            $this->callSilently('migrate', ['--force' => true]);

            $target['password'] = $mysql->createDatabase($server, $target['database'], $target['username']);
            $isCreated = true;
            config(['database.connections.'.self::CONNECTION => [...config('database.connections.mysql'), 'url' => null, 'unix_socket' => '', ...$target]]);
            $this->callSilently('migrate', ['--database' => self::CONNECTION, '--force' => true]);

            foreach ($transfer->transfer(DB::connection(), DB::connection(self::CONNECTION)) as $table => $rows) {
                $this->components->twoColumnDetail($table, "{$rows} iguales");
            }

            EnvironmentFile::set($this->laravel->environmentFilePath(), [
                'DB_CONNECTION' => 'mysql',
                'DB_HOST' => $target['host'],
                'DB_PORT' => $target['port'],
                'DB_DATABASE' => $target['database'],
                'DB_USERNAME' => $target['username'],
                'DB_PASSWORD' => $target['password'],
            ]);
            $isDone = true;
        } catch (DatabaseTransferException|BackupException|PDOException $exception) {
            $this->components->error("{$exception->getMessage()} El sitio sigue usando SQLite.");

            return self::FAILURE;
        } finally {
            if ($isCreated && ! $isDone) {
                DB::purge(self::CONNECTION);
                $mysql->dropDatabase($server, $target['database'], $target['username']);
            }

            $wasDown || $this->callSilently('up');
        }

        $this->callSilently('config:clear');
        $this->components->info('Listo: el sitio ya usa MySQL. El archivo SQLite quedó guardado como estaba.');

        return self::SUCCESS;
    }
}
