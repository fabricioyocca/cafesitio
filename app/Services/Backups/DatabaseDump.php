<?php

namespace App\Services\Backups;

use App\Exceptions\BackupException;

/**
 * How the database in use is copied to a file and brought back.
 */
interface DatabaseDump
{
    /**
     * Name of the file inside the copy. It tells which kind of database it came from.
     */
    public function entry(): string;

    /**
     * Write a consistent copy, even while somebody is using the site.
     *
     * @throws BackupException
     */
    public function write(string $file): void;

    /**
     * @throws BackupException
     */
    public function ensureIsHealthy(string $file): void;

    /**
     * Replace everything in the database with the copy.
     *
     * @throws BackupException
     */
    public function load(string $file): void;
}
