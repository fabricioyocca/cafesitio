<?php

namespace Tests\Feature;

use App\Exceptions\BackupException;
use App\Services\BackupManager;
use App\Services\Backups\MysqlDump;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

/**
 * Uses its own database file: a copy cannot be made inside the transaction of RefreshDatabase.
 */
class BackupTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/manina-test-'.Str::random(12);
        File::makeDirectory("{$this->folder}/imagenes", recursive: true);
        touch("{$this->folder}/base.sqlite");
        config([
            'backup.path' => "{$this->folder}/copias",
            'backup.copy_path' => null,
            'database.connections.archivo' => [...config('database.connections.sqlite'), 'database' => "{$this->folder}/base.sqlite"],
            'database.default' => 'archivo',
            'filesystems.disks.public.root' => "{$this->folder}/imagenes",
        ]);
        Storage::forgetDisk('public');
        Schema::create('migrations', fn (Blueprint $table) => $table->id());
        Schema::create('notas', fn (Blueprint $table) => $table->string('texto'));
        DB::table('notas')->insert(['texto' => 'original']);
        File::put("{$this->folder}/imagenes/foto.webp", 'foto original');
    }

    protected function tearDown(): void
    {
        DB::purge('archivo');
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_copy_brings_back_the_data_and_the_images(): void
    {
        $copy = app(BackupManager::class)->create();
        DB::table('notas')->update(['texto' => 'cambiado']);
        File::delete("{$this->folder}/imagenes/foto.webp");
        $this->travel(1)->minutes();

        $previous = app(BackupManager::class)->restore($copy);

        $this->assertSame('original', DB::table('notas')->value('texto'));
        $this->assertSame('foto original', File::get("{$this->folder}/imagenes/foto.webp"));
        app(BackupManager::class)->restore($previous);
        $this->assertSame('cambiado', DB::table('notas')->value('texto'));
    }

    public function test_file_that_is_not_a_copy_changes_nothing(): void
    {
        $zip = new ZipArchive;
        $zip->open("{$this->folder}/malo.zip", ZipArchive::CREATE);
        $zip->addFromString('base.sqlite', 'esto no es una base');
        $zip->close();

        try {
            app(BackupManager::class)->restore("{$this->folder}/malo.zip");
            $this->fail('It should have been refused.');
        } catch (BackupException) {
            $this->assertSame('original', DB::table('notas')->value('texto'));
        }
    }

    public function test_copy_of_another_kind_of_database_changes_nothing(): void
    {
        $zip = new ZipArchive;
        $zip->open("{$this->folder}/mysql.zip", ZipArchive::CREATE);
        $zip->addFromString('base.sql', '-- Dump completed');
        $zip->close();

        $this->assertThrows(
            fn () => app(BackupManager::class)->restore("{$this->folder}/mysql.zip"),
            BackupException::class,
            'Esa copia es de otro tipo de base de datos que la que usa el sitio ahora.',
        );
        $this->assertSame('original', DB::table('notas')->value('texto'));
    }

    /**
     * Anybody in the computer can read the list of processes.
     */
    public function test_mysql_password_never_appears_in_the_command(): void
    {
        config(['database.connections.mysql.password' => 'clave-"secreta"', 'database.default' => 'mysql']);
        $credentials = null;
        Process::fake(function (PendingProcess $process) use (&$credentials) {
            $path = Str::after($process->command[1], '--defaults-extra-file=');
            $credentials = ['content' => File::get($path), 'mode' => fileperms($path) & 0777, 'path' => $path];

            return Process::result();
        });

        (new MysqlDump)->write("{$this->folder}/base.sql");

        Process::assertRan(fn (PendingProcess $process): bool => ! str_contains(implode(' ', $process->command), 'secreta'));
        $this->assertStringContainsString('password="clave-\\"secreta\\""', $credentials['content']);
        $this->assertSame(0600, $credentials['mode']);
        $this->assertFileDoesNotExist($credentials['path']);
    }

    public function test_mysql_copy_that_was_cut_short_is_refused(): void
    {
        File::put("{$this->folder}/base.sql", 'CREATE TABLE notas (');

        $this->expectException(BackupException::class);

        (new MysqlDump)->ensureIsHealthy("{$this->folder}/base.sql");
    }

    public function test_copy_with_paths_outside_its_folder_is_refused(): void
    {
        $zip = new ZipArchive;
        $zip->open("{$this->folder}/malo.zip", ZipArchive::CREATE);
        $zip->addFile("{$this->folder}/base.sqlite", 'base.sqlite');
        $zip->addFromString('imagenes/../../intruso.php', 'x');
        $zip->close();

        $this->expectException(BackupException::class);

        app(BackupManager::class)->restore("{$this->folder}/malo.zip");
    }

    public function test_daily_copy_is_made_once_a_day_and_duplicated_elsewhere(): void
    {
        File::makeDirectory("{$this->folder}/disco");
        config(['backup.copy_path' => "{$this->folder}/disco"]);

        $this->artisan('copias:crear --diaria')->assertSuccessful();
        $this->travel(1)->seconds();
        $this->artisan('copias:crear --diaria')->assertSuccessful();

        $this->assertCount(1, app(BackupManager::class)->all());
        $this->assertCount(1, File::files("{$this->folder}/disco"));
    }

    public function test_missing_second_folder_is_reported_but_the_copy_is_kept(): void
    {
        config(['backup.copy_path' => "{$this->folder}/desconectado"]);

        $this->artisan('copias:crear')->assertFailed();

        $this->assertCount(1, app(BackupManager::class)->all());
    }

    public function test_old_copies_are_deleted_except_the_last_ones(): void
    {
        config(['backup.keep_at_least' => 1]);
        File::makeDirectory("{$this->folder}/copias");
        foreach (['manina-2020-01-01-100000.zip', 'manina-2020-01-02-100000.zip', 'apuntes.zip'] as $name) {
            File::put("{$this->folder}/copias/{$name}", '');
        }

        $copy = app(BackupManager::class)->create();

        $this->assertEqualsCanonicalizing(['apuntes.zip', basename($copy)], array_map(basename(...), File::files("{$this->folder}/copias")));
    }
}
