<?php

namespace App\Services;

use App\Exceptions\DatabaseTransferException;
use Illuminate\Support\Str;
use PDO;
use PDOException;

/**
 * Creates the database of the site and a user that can only enter that one.
 */
class MysqlServer
{
    private const HOSTS = ['localhost', '127.0.0.1'];

    /**
     * Returns the password of the new user.
     *
     * @throws DatabaseTransferException
     */
    public function createDatabase(PDO $server, string $database, string $user): string
    {
        foreach ([$database, $user] as $name) {
            if (! preg_match('/^[a-z][a-z0-9_]{1,30}$/', $name)) {
                throw new DatabaseTransferException("«{$name}» no sirve como nombre: usá minúsculas, números y guion bajo.");
            }
        }

        $exists = $server->prepare('SELECT (SELECT count(*) FROM information_schema.schemata WHERE schema_name = ?) + (SELECT count(*) FROM mysql.user WHERE user = ?)');
        $exists->execute([$database, $user]);

        if ((int) $exists->fetchColumn() > 0) {
            throw new DatabaseTransferException("Ya existe una base «{$database}» o un usuario «{$user}» en MySQL. No se tocaron: elegí otros nombres con --base y --usuario.");
        }

        $password = Str::password(32, symbols: false);

        try {
            $server->exec("CREATE DATABASE `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            foreach (self::HOSTS as $host) {
                $server->exec("CREATE USER '{$user}'@'{$host}' IDENTIFIED BY '{$password}'");
                $server->exec("GRANT ALL PRIVILEGES ON `{$database}`.* TO '{$user}'@'{$host}'");
            }
        } catch (PDOException $exception) {
            $this->dropDatabase($server, $database, $user);

            // The original message can include the password of the new user.
            throw new DatabaseTransferException("MySQL no dejó crear la base o su usuario (error {$exception->getCode()}).");
        }

        return $password;
    }

    /**
     * Only for what createDatabase just made, when something fails afterwards.
     */
    public function dropDatabase(PDO $server, string $database, string $user): void
    {
        $server->exec("DROP DATABASE IF EXISTS `{$database}`");

        foreach (self::HOSTS as $host) {
            $server->exec("DROP USER IF EXISTS '{$user}'@'{$host}'");
        }
    }
}
