<?php

namespace App\Services;

use App\Exceptions\BackupException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PDO;
use Throwable;
use ZipArchive;

/**
 * Copies of the SQLite database and the uploaded images, made while the site is running.
 */
class BackupManager
{
    public const FILE_PATTERN = '/^manina-(\d{4}-\d{2}-\d{2}-\d{6})\.zip$/';

    private const DATABASE_ENTRY = 'base.sqlite';

    private const IMAGES_ENTRY = 'imagenes/';

    /**
     * Make a copy and delete the old ones. Returns its path.
     *
     * @throws BackupException
     */
    public function create(): string
    {
        $folder = $this->folder();
        $name = 'manina-'.now(config('ordering.timezone'))->format('Y-m-d-His');
        $database = "{$folder}/{$name}.sqlite.tmp";
        $archive = "{$folder}/{$name}.zip";

        try {
            // Unlike copying the file, this is safe while somebody is writing.
            DB::statement('VACUUM INTO ?', [$database]);
            $this->ensureIsHealthy($database);
            $this->compress($database, "{$archive}.tmp");
            File::move("{$archive}.tmp", $archive);
        } finally {
            File::delete([$database, "{$archive}.tmp"]);
        }

        chmod($archive, 0600);
        $this->prune($folder);
        $this->copyElsewhere($archive);

        return $archive;
    }

    /**
     * Existing copies, the newest first.
     *
     * @return Collection<int, array{name: string, path: string, size: int, created_at: CarbonImmutable}>
     */
    public function all(?string $folder = null): Collection
    {
        return collect(File::files($folder ?? $this->folder()))
            ->filter(fn (\SplFileInfo $file): bool => preg_match(self::FILE_PATTERN, $file->getFilename()) === 1)
            ->map(fn (\SplFileInfo $file): array => [
                'name' => $file->getFilename(),
                'path' => $file->getPathname(),
                'size' => $file->getSize(),
                'created_at' => $this->dateOf($file->getFilename()),
            ])
            ->sortByDesc('name')
            ->values();
    }

    public function hasOneFromToday(): bool
    {
        $newest = $this->all()->first();

        return $newest !== null && $newest['created_at']->isSameDay(now(config('ordering.timezone')));
    }

    /**
     * Go back to a copy. What there is now is saved first, and its path is returned.
     *
     * @throws BackupException
     */
    public function restore(string $archive): string
    {
        $database = DB::connection()->getDatabaseName();

        if (! File::isFile($database)) {
            throw new BackupException('Solo se puede restaurar una base SQLite guardada en un archivo.');
        }

        $folder = $this->folder().'/restaurar-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($folder, 0700);

        try {
            $this->extract($archive, $folder);
            $this->ensureIsHealthy("{$folder}/".self::DATABASE_ENTRY);
            $previous = $this->create();

            DB::purge();
            File::copy("{$folder}/".self::DATABASE_ENTRY, "{$database}.restaurada");
            chmod("{$database}.restaurada", File::isFile($database) ? fileperms($database) & 0777 : 0644);
            File::move("{$database}.restaurada", $database);
            File::delete(["{$database}-wal", "{$database}-shm", "{$database}-journal"]);

            if (File::isDirectory("{$folder}/".self::IMAGES_ENTRY)) {
                File::copyDirectory("{$folder}/".self::IMAGES_ENTRY, $this->imagesFolder());
            }

            return $previous;
        } finally {
            File::deleteDirectory($folder);
        }
    }

    /**
     * @throws BackupException
     */
    private function compress(string $database, string $archive): void
    {
        $zip = new ZipArchive;

        if ($zip->open($archive, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new BackupException('No se pudo crear el archivo de la copia.');
        }

        $zip->addFile($database, self::DATABASE_ENTRY);

        foreach (File::isDirectory($this->imagesFolder()) ? File::allFiles($this->imagesFolder()) : [] as $image) {
            $zip->addFile($image->getPathname(), self::IMAGES_ENTRY.str_replace('\\', '/', $image->getRelativePathname()));
        }

        if (! $zip->close()) {
            throw new BackupException('No se pudo escribir la copia. Revisá que haya espacio en el disco.');
        }
    }

    /**
     * Only the entries a copy has are extracted, never paths that leave the folder.
     *
     * @throws BackupException
     */
    private function extract(string $archive, string $folder): void
    {
        $zip = new ZipArchive;

        if ($zip->open($archive) !== true) {
            throw new BackupException('El archivo no es una copia válida.');
        }

        $entries = array_map(fn (int $index): string => $zip->getNameIndex($index), $zip->numFiles > 0 ? range(0, $zip->numFiles - 1) : []);
        $areExpected = collect($entries)->every(fn (string $entry): bool => ! str_contains($entry, '..')
            && ($entry === self::DATABASE_ENTRY || str_starts_with($entry, self::IMAGES_ENTRY)));

        if (! $areExpected || ! in_array(self::DATABASE_ENTRY, $entries, true) || ! $zip->extractTo($folder)) {
            throw new BackupException('El archivo no es una copia válida.');
        }

        $zip->close();
    }

    /**
     * @throws BackupException
     */
    private function ensureIsHealthy(string $database): void
    {
        try {
            $pdo = new PDO("sqlite:{$database}");
            $isHealthy = $pdo->query('PRAGMA integrity_check')->fetchColumn() === 'ok'
                && $pdo->query("SELECT count(*) FROM sqlite_master WHERE name = 'migrations'")->fetchColumn() > 0;
        } catch (Throwable) {
            $isHealthy = false;
        }

        if (! $isHealthy) {
            throw new BackupException('La base de datos de la copia está dañada.');
        }
    }

    /**
     * @throws BackupException
     */
    private function copyElsewhere(string $archive): void
    {
        $folder = config('backup.copy_path');

        if (blank($folder)) {
            return;
        }

        if (! File::isDirectory($folder) || ! File::isWritable($folder) || ! File::copy($archive, "{$folder}/".basename($archive))) {
            throw new BackupException("La copia se guardó, pero no se pudo duplicar en {$folder}. Revisá que el disco esté conectado.");
        }

        $this->prune($folder);
    }

    private function prune(string $folder): void
    {
        $limit = now(config('ordering.timezone'))->subDays(config('backup.keep_days'));

        $this->all($folder)
            ->skip(config('backup.keep_at_least'))
            ->filter(fn (array $backup): bool => $backup['created_at']->lt($limit))
            ->each(fn (array $backup): bool => File::delete($backup['path']));
    }

    private function dateOf(string $name): CarbonImmutable
    {
        preg_match(self::FILE_PATTERN, $name, $matches);

        return CarbonImmutable::createFromFormat('Y-m-d-His', $matches[1], config('ordering.timezone'));
    }

    private function folder(): string
    {
        $folder = config('backup.path');
        File::ensureDirectoryExists($folder, 0700);

        return $folder;
    }

    private function imagesFolder(): string
    {
        return rtrim(Storage::disk(ImageProcessor::DISK)->path(''), '/');
    }
}
