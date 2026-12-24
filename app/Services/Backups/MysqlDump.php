<?php

namespace App\Services\Backups;

use App\Exceptions\BackupException;
use Closure;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;

/**
 * Uses the programs that come with MySQL. The password goes in a private temporary file:
 * as an argument, any user of the computer could read it in the list of processes.
 */
class MysqlDump implements DatabaseDump
{
    private const TIMEOUT_SECONDS = 600;

    /** Last line mysqldump writes. Without it the copy was cut short. */
    private const END_MARK = '-- Dump completed';

    public function entry(): string
    {
        return 'base.sql';
    }

    public function write(string $file): void
    {
        // The file is created first so nobody else can read it while it is being written.
        touch($file);
        chmod($file, 0600);

        $this->run(fn (string $options): array => [
            'mysqldump', $options, '--single-transaction', '--quick', '--no-tablespaces', '--set-gtid-purged=OFF',
            "--result-file={$file}", $this->config('database'),
        ]);
    }

    public function ensureIsHealthy(string $file): void
    {
        $handle = is_file($file) ? fopen($file, 'rb') : false;
        $end = '';

        if ($handle) {
            fseek($handle, -min(200, (int) filesize($file)), SEEK_END);
            $end = (string) stream_get_contents($handle);
            fclose($handle);
        }

        if (! str_contains($end, self::END_MARK)) {
            throw new BackupException('La base de datos de la copia está incompleta.');
        }
    }

    /**
     * Tables newer than the copy are removed too, otherwise updating it afterwards would fail.
     */
    public function load(string $file): void
    {
        Schema::dropAllTables();

        $input = fopen($file, 'rb');

        try {
            $this->run(fn (string $options): array => ['mysql', $options, $this->config('database')], $input);
        } finally {
            fclose($input);
            DB::purge();
        }
    }

    /**
     * @param  Closure(string): list<string>  $command  Receives the option with the connection details.
     * @param  resource|null  $input
     *
     * @throws BackupException
     */
    private function run(Closure $command, mixed $input = null): void
    {
        $credentials = tempnam(sys_get_temp_dir(), 'manina-');

        try {
            chmod($credentials, 0600);
            File::put($credentials, $this->credentials());
            $command = $command("--defaults-extra-file={$credentials}");
            $result = Process::timeout(self::TIMEOUT_SECONDS)->input($input)->run($command);
        } catch (ProcessTimedOutException) {
            throw new BackupException('La base de datos tardó demasiado en responder.');
        } finally {
            File::delete($credentials);
        }

        if ($result->failed()) {
            throw new BackupException("Falló {$command[0]}: ".trim($result->errorOutput()));
        }
    }

    private function credentials(): string
    {
        $lines = collect(['host' => 'host', 'port' => 'port', 'socket' => 'unix_socket', 'user' => 'username', 'password' => 'password'])
            ->map(fn (string $key): ?string => $this->config($key))
            ->filter(fn (?string $value): bool => filled($value))
            ->map(fn (string $value, string $option): string => $option.'="'.addcslashes($value, '"\\').'"');

        return "[client]\n".$lines->join("\n")."\n";
    }

    private function config(string $key): ?string
    {
        return DB::connection()->getConfig($key);
    }
}
