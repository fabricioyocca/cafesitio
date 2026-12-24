<?php

namespace Tests\Feature\Admin;

use App\Enums\StaffRole;
use App\Filament\Pages\Backups;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Livewire\Livewire;

class BackupDownloadTest extends AdminTestCase
{
    private const NAME = 'manina-2026-03-04-100000.zip';

    protected function setUp(): void
    {
        parent::setUp();

        config(['backup.path' => sys_get_temp_dir().'/manina-test-'.Str::random(12)]);
        File::makeDirectory(config('backup.path'));
        File::put(config('backup.path').'/'.self::NAME, 'copia');
        File::put(config('backup.path').'/otro.txt', 'otro');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(config('backup.path'));

        parent::tearDown();
    }

    public function test_administrator_downloads_only_copies(): void
    {
        $url = route('filament.admin.backups.download', ['name' => self::NAME]);

        Livewire::test(Backups::class)->assertSee(['04/03/2026 10:00', $url]);
        $this->get($url)->assertOk()->assertDownload(self::NAME);
        $this->get(route('filament.admin.backups.download', ['name' => 'otro.txt']))->assertNotFound();
    }

    public function test_nobody_else_downloads_them(): void
    {
        $url = route('filament.admin.backups.download', ['name' => self::NAME]);

        $this->actingAs(User::factory()->withRole(StaffRole::Cashier)->create())->get($url)->assertForbidden();
        auth()->logout();
        $this->get($url)->assertRedirect();
    }
}
