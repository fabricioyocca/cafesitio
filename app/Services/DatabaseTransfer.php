<?php

namespace App\Services;

use App\Exceptions\DatabaseTransferException;
use Illuminate\Database\Connection;
use Illuminate\Support\Collection;

/**
 * Copies every row to another database that already has the same empty tables, and then
 * compares both. The origin is only read.
 */
class DatabaseTransfer
{
    /** Temporary data that is created again by itself, and the list of migrations of each database. */
    private const SKIPPED_TABLES = ['migrations', 'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs'];

    private const ROWS_AT_ONCE = 200;

    /**
     * @return array<string, int> Rows copied of each table.
     *
     * @throws DatabaseTransferException
     */
    public function transfer(Connection $from, Connection $to): array
    {
        $tables = $this->tables($from);

        if ($missing = $tables->diff($this->tables($to))->all()) {
            throw new DatabaseTransferException('Faltan tablas en la base nueva: '.implode(', ', $missing).'.');
        }

        if ($used = $tables->filter(fn (string $table): bool => $to->table($table)->exists())->all()) {
            throw new DatabaseTransferException('La base nueva ya tiene datos en: '.implode(', ', $used).'.');
        }

        if ($from->getDriverName() === 'sqlite' && $from->select('PRAGMA foreign_key_check') !== []) {
            throw new DatabaseTransferException('La base actual tiene datos que apuntan a otros que ya no existen.');
        }

        // Rows point to each other in both directions, so the order of the tables cannot solve it.
        $to->getSchemaBuilder()->withoutForeignKeyConstraints(fn () => $to->transaction(
            fn () => $tables->each(fn (string $table) => $this->copy($from, $to, $table)),
        ));

        return $tables->mapWithKeys(fn (string $table): array => [$table => $this->compare($from, $to, $table)])->all();
    }

    private function copy(Connection $from, Connection $to, string $table): void
    {
        $from->table($table)->orderBy($this->orderColumn($from, $table))->chunk(
            self::ROWS_AT_ONCE,
            fn (Collection $rows): bool => $to->table($table)->insert($rows->map(fn (object $row): array => (array) $row)->all()),
        );
    }

    /**
     * @throws DatabaseTransferException
     */
    private function compare(Connection $from, Connection $to, string $table): int
    {
        $column = $this->orderColumn($from, $table);
        $count = $from->table($table)->count();
        $rows = fn (Connection $connection, int $page): array => $connection->table($table)
            ->orderBy($column)
            ->forPage($page, self::ROWS_AT_ONCE)
            ->get()
            ->map(fn (object $row): array => $this->normalize((array) $row))
            ->all();

        $isSame = $count === $to->table($table)->count();

        for ($page = 1; $isSame && ($page - 1) * self::ROWS_AT_ONCE < $count; $page++) {
            $isSame = $rows($from, $page) === $rows($to, $page);
        }

        return $isSame ? $count : throw new DatabaseTransferException("Los datos de «{$table}» no quedaron iguales.");
    }

    /**
     * Each database writes the same value in its own way: 7000 or 7000.00, and JSON with the
     * keys in another order.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function normalize(array $row): array
    {
        ksort($row);

        return array_map(function (mixed $value): mixed {
            if (is_string($value) && preg_match('/^[{\[]/', $value) && is_array($decoded = json_decode($value, true))) {
                return json_encode($this->sortKeys($decoded));
            }

            return is_int($value) || is_float($value) || (is_string($value) && preg_match('/^-?\d{1,12}(\.\d+)?$/', $value))
                ? number_format((float) $value, 4, '.', '')
                : $value;
        }, $row);
    }

    /**
     * @param  array<mixed>  $value
     * @return array<mixed>
     */
    private function sortKeys(array $value): array
    {
        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(fn (mixed $item): mixed => is_array($item) ? $this->sortKeys($item) : $item, $value);
    }

    private function orderColumn(Connection $connection, string $table): string
    {
        $primary = collect($connection->getSchemaBuilder()->getIndexes($table))->firstWhere('primary', true);

        return $primary['columns'][0] ?? $connection->getSchemaBuilder()->getColumnListing($table)[0];
    }

    /**
     * @return Collection<int, string>
     */
    private function tables(Connection $connection): Collection
    {
        $schema = $connection->getSchemaBuilder();

        return collect($schema->getTableListing($schema->getCurrentSchemaListing(), schemaQualified: false))
            ->diff(self::SKIPPED_TABLES)
            ->sort()
            ->values();
    }
}
