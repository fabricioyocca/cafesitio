<?php

namespace App\Services;

use App\Exceptions\BackupException;
use App\Services\Backups\DatabaseDump;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * Copies of the database and the uploaded images, made while the site is running.
 */
class BackupManager
{
    public const FILE_PATTERN = '/^manina-(\d{4}-\d{2}-\d{2}-\d{6})\.zip$/';

    /** Names a database can have inside a copy. */
    private const DATABASE_ENTRIES = ['base.sqlite', 'base.sql'];

    private const IMAGES_ENTRY = 'imagenes/';

    public function __construct(private DatabaseDump $dump) {}

    /**
     * Make a copy and delete the old ones. Returns its path.
     *
     * @throws BackupException
     */
    public function create(): string
    {
        $folder = $this->folder();
        $name = 'manina-'.now(config('ordering.timezone'))->format('Y-m-d-His');
        $database = "{$folder}/{$name}.base.tmp";
        $archive = "{$folder}/{$name}.zip";

        try {
            $this->dump->write($database);
            $this->dump->ensureIsHealthy($database);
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
        $folder = $this->folder().'/restaurar-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($folder, 0700);

        try {
            $this->extract($archive, $folder);
            $this->dump->ensureIsHealthy("{$folder}/{$this->dump->entry()}");
            $previous = $this->create();

            try {
                $this->dump->load("{$folder}/{$this->dump->entry()}");
            } catch (BackupException $exception) {
                throw new BackupException("{$exception->getMessage()} Lo que había antes está guardado en {$previous}", previous: $exception);
            }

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

        $zip->addFile($database, $this->dump->entry());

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
            && (in_array($entry, self::DATABASE_ENTRIES, true) || str_starts_with($entry, self::IMAGES_ENTRY)));

        if (! $areExpected || array_intersect(self::DATABASE_ENTRIES, $entries) === []) {
            throw new BackupException('El archivo no es una copia válida.');
        }

        if (! in_array($this->dump->entry(), $entries, true)) {
            throw new BackupException('Esa copia es de otro tipo de base de datos que la que usa el sitio ahora.');
        }

        if (! $zip->extractTo($folder)) {
            throw new BackupException('No se pudo abrir la copia. Revisá que haya espacio en el disco.');
        }

        $zip->close();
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
